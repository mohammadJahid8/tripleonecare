<?php

namespace Tests\Feature\Fak;

use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use App\Models\KitType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MigrateLegacyFirstAidAuditsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_one_instance_per_kit_type_location_pair_and_audit_per_row(): void
    {
        $kitType = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();
        $contact = Contact::factory()->create();
        $user = User::factory()->create();

        $this->insertLegacyAudit([
            'kit_type_id' => $kitType->id,
            'customer_location_id' => $location->id,
            'contact_id' => $contact->id,
            'auditor_id' => $user->id,
            'audited_at' => '2026-01-15',
            'next_audit_due' => '2027-01-15',
            'items' => json_encode([
                ['name' => 'Plasters', 'qty_required' => 20, 'qty_found' => 15, 'action' => 'ok'],
                ['name' => 'Bandages', 'qty_required' => 5, 'qty_found' => 2, 'action' => 'requires_warehouse_replacement'],
            ]),
            'notes' => 'first',
        ]);
        $this->insertLegacyAudit([
            'kit_type_id' => $kitType->id,
            'customer_location_id' => $location->id,
            'contact_id' => $contact->id,
            'auditor_id' => $user->id,
            'audited_at' => '2026-04-20',
            'items' => json_encode([]),
            'notes' => 'second',
        ]);

        $this->artisan('fak:migrate-legacy')->assertSuccessful();

        $this->assertSame(1, KitInstance::count());
        $this->assertSame(2, KitAudit::count());

        $instance = KitInstance::query()->firstOrFail();
        $this->assertSame($kitType->id, $instance->kit_type_id);
        $this->assertSame($location->id, $instance->customer_location_id);
        $this->assertCount(2, $instance->kitAudits);
        $this->assertSame(2, KitAuditItem::count());
    }

    public function test_dry_run_does_not_persist(): void
    {
        $kitType = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();
        $contact = Contact::factory()->create();
        $user = User::factory()->create();

        $this->insertLegacyAudit([
            'kit_type_id' => $kitType->id,
            'customer_location_id' => $location->id,
            'contact_id' => $contact->id,
            'auditor_id' => $user->id,
            'audited_at' => '2026-01-15',
            'items' => json_encode([
                ['name' => 'Plasters', 'qty_required' => 20, 'qty_found' => 15, 'action' => 'ok'],
            ]),
        ]);

        $this->artisan('fak:migrate-legacy', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame(0, KitInstance::count());
        $this->assertSame(0, KitAudit::count());
        $this->assertSame(0, KitAuditItem::count());
    }

    public function test_skips_rows_with_null_kit_type_or_location(): void
    {
        $kitType = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();
        $contact = Contact::factory()->create();
        $user = User::factory()->create();

        $this->insertLegacyAudit([
            'kit_type_id' => $kitType->id,
            'customer_location_id' => null,
            'contact_id' => $contact->id,
            'auditor_id' => $user->id,
            'audited_at' => '2026-01-15',
            'items' => json_encode([]),
        ]);

        $this->artisan('fak:migrate-legacy')->assertSuccessful();

        $this->assertSame(0, KitInstance::count());
        $this->assertSame(0, KitAudit::count());
    }

    public function test_idempotent_does_not_duplicate_kit_instances_on_rerun(): void
    {
        $kitType = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();
        $contact = Contact::factory()->create();
        $user = User::factory()->create();

        $this->insertLegacyAudit([
            'kit_type_id' => $kitType->id,
            'customer_location_id' => $location->id,
            'contact_id' => $contact->id,
            'auditor_id' => $user->id,
            'audited_at' => '2026-01-15',
            'items' => json_encode([]),
        ]);

        $this->artisan('fak:migrate-legacy')->assertSuccessful();
        $this->artisan('fak:migrate-legacy')->assertSuccessful();

        $this->assertSame(1, KitInstance::count());
        $this->assertSame(2, KitAudit::count());
    }

    public function test_migrates_items_json_into_kit_audit_items_with_action_mapping(): void
    {
        $kitType = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();
        $contact = Contact::factory()->create();
        $user = User::factory()->create();

        $this->insertLegacyAudit([
            'kit_type_id' => $kitType->id,
            'customer_location_id' => $location->id,
            'contact_id' => $contact->id,
            'auditor_id' => $user->id,
            'audited_at' => '2026-01-15',
            'items' => json_encode([
                ['name' => 'Plasters', 'qty_required' => 20, 'qty_found' => 15, 'action' => 'replaced_on_site'],
                ['name' => 'Bandages', 'qty_required' => 5, 'qty_found' => 2, 'action' => 'requires_warehouse_replacement'],
                ['name' => 'Snake Bite Kit', 'qty_required' => 1, 'qty_found' => 0, 'action' => 'unknown_action'],
            ]),
        ]);

        $this->artisan('fak:migrate-legacy')->assertSuccessful();

        $audit = KitAudit::query()->firstOrFail();
        $this->assertSame(3, $audit->items()->count());

        $this->assertDatabaseHas('kit_audit_items', [
            'item_name' => 'Plasters',
            'required_qty' => 20,
            'qty_found' => 15,
            'action' => 'replaced_on_site',
        ]);
        $this->assertDatabaseHas('kit_audit_items', [
            'item_name' => 'Bandages',
            'action' => 'requires_warehouse_replacement',
        ]);
        // Unknown actions should be defaulted to 'ok'.
        $this->assertDatabaseHas('kit_audit_items', [
            'item_name' => 'Snake Bite Kit',
            'action' => 'ok',
        ]);
    }

    public function test_skips_soft_deleted_first_aid_audits(): void
    {
        $kitType = KitType::factory()->create();
        $location = CustomerLocation::factory()->create();
        $contact = Contact::factory()->create();
        $user = User::factory()->create();

        $this->insertLegacyAudit([
            'kit_type_id' => $kitType->id,
            'customer_location_id' => $location->id,
            'contact_id' => $contact->id,
            'auditor_id' => $user->id,
            'audited_at' => '2026-01-15',
            'items' => json_encode([]),
            'deleted_at' => now()->toDateTimeString(),
        ]);

        $this->artisan('fak:migrate-legacy')->assertSuccessful();

        $this->assertSame(0, KitInstance::count());
        $this->assertSame(0, KitAudit::count());
    }

    /**
     * Insert a raw row into first_aid_audits so we don't depend on the
     * legacy model's casts or factory definition.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function insertLegacyAudit(array $overrides): void
    {
        DB::table('first_aid_audits')->insert(array_merge([
            'created_at' => now(),
            'updated_at' => now(),
            'time_started' => null,
            'time_finished' => null,
            'audit_frequency_months' => null,
            'photos' => null,
            'notes' => null,
            'next_audit_due' => null,
            'deleted_at' => null,
        ], $overrides));
    }
}
