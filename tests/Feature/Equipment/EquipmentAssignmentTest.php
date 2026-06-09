<?php

namespace Tests\Feature\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigning_equipment_creates_pivot_row_and_sets_current_holder(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::factory()->create();

        $assignment = EquipmentAssignment::create([
            'equipment_id' => $equipment->id,
            'user_id' => $user->id,
            'checked_out_at' => now(),
            'condition_on_checkout' => 'good',
        ]);

        $this->assertDatabaseHas('equipment_assignments', [
            'id' => $assignment->id,
            'equipment_id' => $equipment->id,
            'user_id' => $user->id,
            'returned_at' => null,
        ]);

        $equipment->refresh();
        $this->assertTrue($equipment->isAssigned());
        $this->assertNotNull($equipment->currentHolder());
        $this->assertSame($user->id, $equipment->currentHolder()->id);
    }

    public function test_returning_equipment_sets_returned_at_and_clears_current_holder(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::factory()->create();

        $assignment = EquipmentAssignment::factory()->create([
            'equipment_id' => $equipment->id,
            'user_id' => $user->id,
        ]);

        $assignment->update([
            'returned_at' => now(),
            'condition_on_return' => 'good',
        ]);

        $equipment->refresh();
        $equipment->load('currentAssignment');

        $this->assertFalse($equipment->isAssigned());
        $this->assertNull($equipment->currentHolder());
        $this->assertDatabaseHas('equipment_assignments', [
            'id' => $assignment->id,
            'condition_on_return' => 'good',
        ]);
        $this->assertNotNull($assignment->fresh()->returned_at);
    }

    public function test_current_and_historical_scopes_partition_assignments(): void
    {
        $equipment = Equipment::factory()->create();

        $current = EquipmentAssignment::factory()->create(['equipment_id' => $equipment->id]);
        $past = EquipmentAssignment::factory()->returned()->create(['equipment_id' => $equipment->id]);

        $this->assertEquals([$current->id], EquipmentAssignment::current()->pluck('id')->all());
        $this->assertEquals([$past->id], EquipmentAssignment::historical()->pluck('id')->all());
    }

    public function test_equipment_cost_value_accessors_round_trip_through_cents(): void
    {
        $equipment = Equipment::factory()->create();

        $equipment->cost = 199.95;
        $equipment->value = 250.00;
        $equipment->save();

        $equipment->refresh();

        $this->assertSame(19995, $equipment->cost_cents);
        $this->assertSame(25000, $equipment->value_cents);
        $this->assertEqualsWithDelta(199.95, $equipment->cost, 0.001);
        $this->assertEqualsWithDelta(250.00, $equipment->value, 0.001);
    }
}
