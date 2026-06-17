<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Pages\Warehouse\FakReplacementsQueue;
use App\Filament\Resources\KitAudits\Pages\CreateKitAudit;
use App\Filament\Resources\KitAudits\Pages\EditKitAudit;
use App\Filament\Resources\KitAudits\Pages\ListKitAudits;
use App\Filament\Resources\KitAudits\Pages\ViewKitAudit;
use App\Mail\ReportMail;
use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class KitAuditResourceTest extends TestCase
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

    /**
     * Header fields for a create-form submission (kit type with an empty catalog,
     * so the items repeater starts blank and we can supply our own rows).
     *
     * @return array<string, mixed>
     */
    private function createHeader(string $auditDate = '2026-05-10', int $frequency = 3): array
    {
        $contact = Contact::factory()->create();
        $location = CustomerLocation::factory()->create(['contact_id' => $contact->id]);
        $kitType = KitType::factory()->create(['items' => []]);

        return [
            'auditor_user_id' => $this->superAdmin->id,
            'audit_date' => $auditDate,
            'audit_frequency_months' => $frequency,
            'kit_type_id' => $kitType->id,
            'kit_contact_id' => $contact->id,
            'kit_customer_location_id' => $location->id,
            'kit_name' => 'Reception',
        ];
    }

    public function test_super_admin_can_render_list_create_view_and_edit_pages(): void
    {
        $audit = KitAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        Livewire::test(ListKitAudits::class)->assertSuccessful();
        Livewire::test(CreateKitAudit::class)->assertSuccessful();
        Livewire::test(EditKitAudit::class, ['record' => $audit->id])->assertSuccessful();
        Livewire::test(ViewKitAudit::class, ['record' => $audit->id])->assertSuccessful();
    }

    public function test_selecting_a_kit_type_populates_items_from_the_catalog(): void
    {
        $kitType = KitType::factory()->create([
            'items' => [
                ['item' => 'Burn Gel', 'qty' => 3],
                ['item' => 'Bandages', 'qty' => 5],
            ],
        ]);

        $component = Livewire::test(CreateKitAudit::class)
            ->set('data.kit_type_id', $kitType->id);

        $items = array_values($component->get('data.items'));

        $this->assertCount(2, $items);
        $this->assertSame('Burn Gel', $items[0]['item_name']);
        $this->assertSame(3, (int) $items[0]['required_qty']);
        $this->assertSame(0, (int) $items[0]['warehouse_qty']);
        $this->assertNull($items[0]['qty_found']);
    }

    public function test_audit_frequency_drives_the_next_audit_date(): void
    {
        $audit = KitAudit::factory()->create([
            'audit_date' => '2026-06-13',
            'audit_frequency_months' => 3,
            'next_audit_date' => null,
        ]);

        $this->assertSame('2026-09-13', $audit->next_audit_date->toDateString());

        $audit->update(['audit_frequency_months' => 12]);
        $this->assertSame('2027-06-13', $audit->fresh()->next_audit_date->toDateString());
    }

    public function test_warehouse_qty_drives_the_warehouse_queue(): void
    {
        $warehouse = KitAuditItem::factory()->create(['qty_found' => 1, 'warehouse_qty' => 4]);
        $noWarehouse = KitAuditItem::factory()->create(['qty_found' => 3, 'warehouse_qty' => 0]);

        $this->assertSame('requires_warehouse_replacement', $warehouse->fresh()->action);
        $this->assertNotSame('requires_warehouse_replacement', $noWarehouse->fresh()->action);

        $this->assertSame(1, KitAuditItem::query()->pendingWarehouseReplacement()->count());
    }

    public function test_warehouse_item_shows_in_queue_and_clears_on_fulfil(): void
    {
        $item = KitAuditItem::factory()->create(['item_name' => 'Burn Gel', 'warehouse_qty' => 5]);

        Livewire::test(FakReplacementsQueue::class)
            ->assertCanSeeTableRecords([$item])
            ->callAction(TestAction::make('markFulfilled')->table($item));

        $this->assertNotNull($item->fresh()->fulfilled_at);

        Livewire::test(FakReplacementsQueue::class)->assertCanNotSeeTableRecords([$item]);
    }

    public function test_creating_an_audit_persists_items_and_emails_warehouse_on_warehouse_qty(): void
    {
        Mail::fake();

        Livewire::test(CreateKitAudit::class)
            ->fillForm($this->createHeader())
            ->set('data.items', [
                ['item_name' => 'Burn Gel', 'required_qty' => 5, 'qty_found' => 2, 'warehouse_qty' => 3, 'photo' => null],
                ['item_name' => 'Bandages', 'required_qty' => 5, 'qty_found' => 5, 'warehouse_qty' => 0, 'photo' => null],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $audit = KitAudit::query()->latest('id')->firstOrFail();
        $this->assertSame(2, $audit->items()->count());
        $this->assertDatabaseHas(KitAuditItem::class, [
            'kit_audit_id' => $audit->id,
            'item_name' => 'Burn Gel',
            'warehouse_qty' => 3,
            'action' => 'requires_warehouse_replacement',
        ]);

        Mail::assertSent(ReportMail::class);
    }

    public function test_items_with_blank_order_and_warehouse_save_as_zero(): void
    {
        Mail::fake();

        Livewire::test(CreateKitAudit::class)
            ->fillForm($this->createHeader())
            ->set('data.items', [
                ['item_name' => 'Gauze', 'required_qty' => 4, 'qty_found' => null, 'warehouse_qty' => null, 'photo' => null],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(KitAuditItem::class, [
            'item_name' => 'Gauze',
            'required_qty' => 4,
            'qty_found' => 0,
            'warehouse_qty' => 0,
            'action' => 'ok',
        ]);

        Mail::assertNothingSent();
    }

    public function test_creating_an_audit_without_warehouse_qty_does_not_email(): void
    {
        Mail::fake();

        Livewire::test(CreateKitAudit::class)
            ->fillForm($this->createHeader())
            ->set('data.items', [
                ['item_name' => 'Plasters', 'required_qty' => 20, 'qty_found' => 18, 'warehouse_qty' => 0, 'photo' => null],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Mail::assertNothingSent();
        $this->assertSame(0, KitAuditItem::query()->pendingWarehouseReplacement()->count());
    }

    public function test_editing_an_audit_does_not_resend_warehouse_email(): void
    {
        Mail::fake();

        $audit = KitAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        Livewire::test(EditKitAudit::class, ['record' => $audit->id])
            ->fillForm(['notes' => 'updated note'])
            ->call('save')
            ->assertHasNoFormErrors();

        Mail::assertNothingSent();
    }
}
