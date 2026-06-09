<?php

namespace Tests\Feature\Aed;

use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use App\Models\CustomerLocation;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AedSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_device_has_many_consumables_and_audits(): void
    {
        $device = AedDevice::factory()->create();
        AedConsumable::factory()->for($device, 'device')->create(['kind' => 'battery']);
        AedConsumable::factory()->for($device, 'device')->create(['kind' => 'pads']);
        AedAudit::factory()->for($device, 'device')->create();

        $this->assertCount(2, $device->fresh()->consumables);
        $this->assertCount(1, $device->fresh()->aedAudits);
    }

    public function test_consumable_belongs_to_device_with_kind_and_expiry(): void
    {
        $device = AedDevice::factory()->create();
        $consumable = AedConsumable::factory()->for($device, 'device')->create([
            'kind' => 'pads',
            'expiry_date' => '2027-08-01',
        ]);

        $this->assertSame($device->id, $consumable->device->id);
        $this->assertSame('pads', $consumable->kind);
        $this->assertSame('2027-08-01', $consumable->expiry_date->format('Y-m-d'));
    }

    public function test_consumable_current_scope_excludes_replaced(): void
    {
        $device = AedDevice::factory()->create();
        AedConsumable::factory()->for($device, 'device')->create(['kind' => 'battery', 'replaced_at' => now()]);
        $current = AedConsumable::factory()->for($device, 'device')->create(['kind' => 'battery']);

        $this->assertCount(1, AedConsumable::current()->where('aed_device_id', $device->id)->get());
        $this->assertSame($current->id, AedConsumable::current()->where('aed_device_id', $device->id)->first()->id);
    }

    public function test_audit_belongs_to_device_and_auditor(): void
    {
        $auditor = User::factory()->create();
        $device = AedDevice::factory()->create();
        $audit = AedAudit::factory()->for($device, 'device')->create([
            'auditor_user_id' => $auditor->id,
        ]);

        $this->assertSame($device->id, $audit->device->id);
        $this->assertSame($auditor->id, $audit->auditor->id);
    }

    public function test_audit_auto_computes_next_audit_date_one_year_later_when_not_provided(): void
    {
        $device = AedDevice::factory()->create();
        $audit = AedAudit::factory()->for($device, 'device')->create([
            'audit_date' => '2026-05-10',
            'next_audit_date' => null,
        ]);

        $this->assertSame('2027-05-10', $audit->fresh()->next_audit_date->format('Y-m-d'));
    }

    public function test_audit_respects_explicit_next_audit_date(): void
    {
        $device = AedDevice::factory()->create();
        $audit = AedAudit::factory()->for($device, 'device')->create([
            'audit_date' => '2026-05-10',
            'next_audit_date' => '2026-11-15',
        ]);

        $this->assertSame('2026-11-15', $audit->fresh()->next_audit_date->format('Y-m-d'));
    }

    public function test_audit_can_snapshot_consumables_active_at_audit_time(): void
    {
        $device = AedDevice::factory()->create();
        $battery = AedConsumable::factory()->for($device, 'device')->create(['kind' => 'battery']);
        $pads = AedConsumable::factory()->for($device, 'device')->create(['kind' => 'pads']);
        $audit = AedAudit::factory()->for($device, 'device')->create();

        $audit->consumablesAtTimeOfAudit()->attach([$battery->id, $pads->id]);

        $snapshot = $audit->fresh()->consumablesAtTimeOfAudit;
        $this->assertCount(2, $snapshot);
        $this->assertEqualsCanonicalizing([$battery->id, $pads->id], $snapshot->pluck('id')->all());
    }

    public function test_device_belongs_to_region_via_customer_location(): void
    {
        $region = Region::factory()->create();
        $location = CustomerLocation::factory()->create(['region_id' => $region->id]);
        $device = AedDevice::factory()->create(['customer_location_id' => $location->id]);

        $this->assertSame($region->id, $device->fresh()->region_id);
    }
}
