<?php

namespace Tests\Feature\Fak;

use App\Models\CustomerLocation;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use App\Models\KitType;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_kit_instance_belongs_to_kit_type_and_location(): void
    {
        $type = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();
        $instance = KitInstance::factory()->for($type)->for($location)->create();

        $this->assertSame($type->id, $instance->kit_type_id);
        $this->assertSame($location->id, $instance->customer_location_id);
        $this->assertInstanceOf(KitType::class, $instance->kitType);
        $this->assertInstanceOf(CustomerLocation::class, $instance->customerLocation);
    }

    public function test_kit_instance_inherits_region_from_location_on_create(): void
    {
        $region = Region::factory()->create();
        $location = CustomerLocation::factory()->create(['region_id' => $region->id]);
        $type = KitType::factory()->create();

        $instance = KitInstance::factory()->for($type)->for($location)->create();

        $this->assertSame($region->id, $instance->fresh()->region_id);
    }

    public function test_kit_audit_belongs_to_instance_and_auditor(): void
    {
        $instance = KitInstance::factory()->create();
        $user = User::factory()->create();
        $audit = KitAudit::factory()->for($instance)->state(['auditor_user_id' => $user->id])->create();

        $this->assertSame($instance->id, $audit->kit_instance_id);
        $this->assertSame($user->id, $audit->auditor_user_id);
        $this->assertInstanceOf(KitInstance::class, $audit->kitInstance);
        $this->assertInstanceOf(User::class, $audit->auditor);
    }

    public function test_kit_audit_auto_computes_next_audit_date_from_frequency(): void
    {
        $type = KitType::factory()->create();
        $instance = KitInstance::factory()->for($type)->create();
        $audit = KitAudit::factory()->for($instance)->create([
            'audit_date' => '2026-05-10',
            'next_audit_date' => null,
        ]);

        // Default frequency is 12 months when kit_types doesn't have audit_frequency_months
        // (FAK kit_types don't have that column — first_aid_audits has audit_frequency_months
        // per audit instead). Use 12-month default for instance audits.
        $this->assertSame('2027-05-10', $audit->fresh()->next_audit_date->format('Y-m-d'));
    }

    public function test_kit_audit_respects_explicit_next_audit_date(): void
    {
        $audit = KitAudit::factory()->create([
            'audit_date' => '2026-05-10',
            'next_audit_date' => '2026-08-10',
        ]);

        $this->assertSame('2026-08-10', $audit->fresh()->next_audit_date->format('Y-m-d'));
    }

    public function test_kit_audit_has_many_items(): void
    {
        $audit = KitAudit::factory()->create();
        KitAuditItem::factory()->for($audit, 'audit')->count(3)->create();

        $this->assertCount(3, $audit->fresh()->items);
    }

    public function test_warehouse_replacement_scope_filters_audit_items(): void
    {
        $audit = KitAudit::factory()->create();
        KitAuditItem::factory()->for($audit, 'audit')->create(['action' => 'ok']);
        KitAuditItem::factory()->for($audit, 'audit')->create(['action' => 'replaced_on_site']);
        KitAuditItem::factory()->for($audit, 'audit')->create(['action' => 'requires_warehouse_replacement']);

        $this->assertSame(1, KitAuditItem::pendingWarehouseReplacement()->count());
    }

    public function test_warehouse_replacement_scope_excludes_fulfilled(): void
    {
        $audit = KitAudit::factory()->create();
        KitAuditItem::factory()->for($audit, 'audit')->create([
            'action' => 'requires_warehouse_replacement',
            'fulfilled_at' => now(),
        ]);

        $this->assertSame(0, KitAuditItem::pendingWarehouseReplacement()->count());
    }
}
