<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\EquipmentStatus;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->actingAs($this->superAdmin);

        config(['audit.console' => true]);
    }

    public function test_status_is_cast_to_enum(): void
    {
        $equipment = Equipment::factory()->create();

        $this->assertInstanceOf(EquipmentStatus::class, $equipment->status);
        $this->assertSame(EquipmentStatus::Available, $equipment->status);
    }

    public function test_can_create_equipment_via_resource(): void
    {
        Livewire::test(CreateEquipment::class)
            ->fillForm([
                'serial_number' => 'AED-12345',
                'type' => 'AED',
                'status' => EquipmentStatus::Available->value,
                'location' => 'Cape Town Office',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Equipment::class, [
            'serial_number' => 'AED-12345',
            'type' => 'AED',
            'status' => 'available',
        ]);
    }

    public function test_serial_number_must_be_unique(): void
    {
        Equipment::factory()->create(['serial_number' => 'TAKEN-001']);

        Livewire::test(CreateEquipment::class)
            ->fillForm([
                'serial_number' => 'TAKEN-001',
                'type' => 'AED',
                'status' => EquipmentStatus::Available->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['serial_number']);
    }

    public function test_assign_action_sets_assignee_and_status_and_writes_audit(): void
    {
        $equipment = Equipment::factory()->create(['status' => EquipmentStatus::Available]);
        $assignee = User::factory()->create();

        Livewire::test(ListEquipment::class)
            ->callAction(
                TestAction::make('assign')->table($equipment),
                ['assigned_to' => $assignee->id],
            );

        $equipment->refresh();

        $this->assertSame($assignee->id, $equipment->assigned_to);
        $this->assertSame(EquipmentStatus::Assigned, $equipment->status);
        $this->assertGreaterThanOrEqual(1, $equipment->audits()->count());
    }

    public function test_unassign_action_clears_assignee_and_returns_to_available(): void
    {
        $assignee = User::factory()->create();
        $equipment = Equipment::factory()->assigned()->create(['assigned_to' => $assignee->id]);

        Livewire::test(ListEquipment::class)
            ->callAction(TestAction::make('unassign')->table($equipment));

        $equipment->refresh();

        $this->assertNull($equipment->assigned_to);
        $this->assertSame(EquipmentStatus::Available, $equipment->status);
    }

    public function test_retire_action_clears_assignee_and_sets_retired(): void
    {
        $assignee = User::factory()->create();
        $equipment = Equipment::factory()->assigned()->create(['assigned_to' => $assignee->id]);

        Livewire::test(ListEquipment::class)
            ->callAction(TestAction::make('retire')->table($equipment));

        $equipment->refresh();

        $this->assertNull($equipment->assigned_to);
        $this->assertSame(EquipmentStatus::Retired, $equipment->status);
    }

    public function test_assign_action_is_hidden_for_retired_equipment(): void
    {
        $equipment = Equipment::factory()->retired()->create();

        Livewire::test(ListEquipment::class)
            ->assertActionHidden(TestAction::make('assign')->table($equipment))
            ->assertActionHidden(TestAction::make('retire')->table($equipment));
    }

    public function test_can_edit_equipment_to_change_type_and_location(): void
    {
        $equipment = Equipment::factory()->create([
            'type' => 'AED',
            'location' => 'Old Location',
        ]);

        Livewire::test(EditEquipment::class, ['record' => $equipment->id])
            ->fillForm([
                'type' => 'Defibrillator',
                'location' => 'New Location',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $equipment->refresh();

        $this->assertSame('Defibrillator', $equipment->type);
        $this->assertSame('New Location', $equipment->location);
    }
}
