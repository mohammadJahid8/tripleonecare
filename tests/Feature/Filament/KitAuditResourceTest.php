<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\KitAudits\Pages\CreateKitAudit;
use App\Filament\Resources\KitAudits\Pages\EditKitAudit;
use App\Filament\Resources\KitAudits\Pages\ListKitAudits;
use App\Filament\Resources\KitAudits\Pages\ViewKitAudit;
use App\Mail\ReportMail;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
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

    public function test_super_admin_can_render_list_create_view_and_edit_pages(): void
    {
        $audit = KitAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        Livewire::test(ListKitAudits::class)->assertSuccessful();
        Livewire::test(CreateKitAudit::class)->assertSuccessful();
        Livewire::test(EditKitAudit::class, ['record' => $audit->id])->assertSuccessful();
        Livewire::test(ViewKitAudit::class, ['record' => $audit->id])->assertSuccessful();
    }

    public function test_audit_create_emails_warehouse_when_items_require_replacement(): void
    {
        Mail::fake();

        $instance = KitInstance::factory()->create();

        Livewire::test(CreateKitAudit::class)
            ->fillForm([
                'kit_instance_id' => $instance->id,
                'audit_date' => '2026-05-10',
                'auditor_user_id' => $this->superAdmin->id,
                'items' => [
                    ['item_name' => 'Plasters', 'required_qty' => 20, 'qty_found' => 15, 'action' => 'requires_warehouse_replacement', 'photo' => null],
                    ['item_name' => 'Bandages', 'required_qty' => 5, 'qty_found' => 5, 'action' => 'ok', 'photo' => null],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(KitAudit::class, [
            'kit_instance_id' => $instance->id,
        ]);

        Mail::assertSent(ReportMail::class, function (ReportMail $mail) use ($instance) {
            return str_contains($mail->mailSubject, $instance->kitType->name)
                && str_contains($mail->mailSubject, $instance->customerLocation->name)
                && $mail->pdfBytes !== null
                && str_starts_with($mail->pdfBytes, '%PDF');
        });
    }

    public function test_audit_create_does_not_email_when_no_warehouse_items(): void
    {
        Mail::fake();

        $instance = KitInstance::factory()->create();

        Livewire::test(CreateKitAudit::class)
            ->fillForm([
                'kit_instance_id' => $instance->id,
                'audit_date' => '2026-05-10',
                'auditor_user_id' => $this->superAdmin->id,
                'items' => [
                    ['item_name' => 'Plasters', 'required_qty' => 20, 'qty_found' => 15, 'action' => 'replaced_on_site', 'photo' => null],
                    ['item_name' => 'Bandages', 'required_qty' => 5, 'qty_found' => 5, 'action' => 'ok', 'photo' => null],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Mail::assertNothingSent();
    }

    public function test_items_repeater_persists_to_kit_audit_items_table(): void
    {
        Mail::fake();

        $instance = KitInstance::factory()->create();

        Livewire::test(CreateKitAudit::class)
            ->fillForm([
                'kit_instance_id' => $instance->id,
                'audit_date' => '2026-05-10',
                'auditor_user_id' => $this->superAdmin->id,
                'items' => [
                    ['item_name' => 'Plasters', 'required_qty' => 20, 'qty_found' => 18, 'action' => 'ok', 'photo' => null],
                    ['item_name' => 'Burn Gel', 'required_qty' => 2, 'qty_found' => 0, 'action' => 'requires_warehouse_replacement', 'photo' => null],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $audit = KitAudit::query()->where('kit_instance_id', $instance->id)->latest('id')->firstOrFail();
        $this->assertSame(2, $audit->items()->count());

        $this->assertDatabaseHas(KitAuditItem::class, [
            'kit_audit_id' => $audit->id,
            'item_name' => 'Plasters',
            'required_qty' => 20,
            'qty_found' => 18,
            'action' => 'ok',
        ]);
        $this->assertDatabaseHas(KitAuditItem::class, [
            'kit_audit_id' => $audit->id,
            'item_name' => 'Burn Gel',
            'action' => 'requires_warehouse_replacement',
        ]);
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
