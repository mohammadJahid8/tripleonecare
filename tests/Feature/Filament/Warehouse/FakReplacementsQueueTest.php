<?php

namespace Tests\Feature\Filament\Warehouse;

use App\Authorization\CanonicalRoles;
use App\Filament\Pages\Warehouse\FakReplacementsQueue;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FakReplacementsQueueTest extends TestCase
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
    }

    public function test_queue_lists_only_pending_warehouse_items(): void
    {
        $audit = KitAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        $pending = KitAuditItem::factory()->create([
            'kit_audit_id' => $audit->id,
            'action' => 'requires_warehouse_replacement',
            'fulfilled_at' => null,
        ]);
        $alreadyFulfilled = KitAuditItem::factory()->create([
            'kit_audit_id' => $audit->id,
            'action' => 'requires_warehouse_replacement',
            'fulfilled_at' => now(),
        ]);
        $okItem = KitAuditItem::factory()->create([
            'kit_audit_id' => $audit->id,
            'action' => 'ok',
            'fulfilled_at' => null,
        ]);
        $replacedOnSite = KitAuditItem::factory()->create([
            'kit_audit_id' => $audit->id,
            'action' => 'replaced_on_site',
            'fulfilled_at' => null,
        ]);

        Livewire::test(FakReplacementsQueue::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$alreadyFulfilled, $okItem, $replacedOnSite]);
    }

    public function test_mark_fulfilled_sets_fulfilled_at(): void
    {
        $audit = KitAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        $item = KitAuditItem::factory()->create([
            'kit_audit_id' => $audit->id,
            'action' => 'requires_warehouse_replacement',
            'fulfilled_at' => null,
        ]);

        Livewire::test(FakReplacementsQueue::class)
            ->callAction(TestAction::make('markFulfilled')->table($item))
            ->assertSuccessful();

        $this->assertNotNull($item->fresh()->fulfilled_at);
    }
}
