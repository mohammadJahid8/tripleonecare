<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\AedAudits\Pages\CreateAedAudit;
use App\Filament\Resources\AedAudits\Pages\EditAedAudit;
use App\Filament\Resources\AedAudits\Pages\ListAedAudits;
use App\Filament\Resources\AedAudits\Pages\ViewAedAudit;
use App\Mail\ReportMail;
use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use App\Models\CustomerLocation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AedAuditResourceTest extends TestCase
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
        $audit = AedAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        Livewire::test(ListAedAudits::class)->assertSuccessful();
        Livewire::test(CreateAedAudit::class)->assertSuccessful();
        Livewire::test(EditAedAudit::class, ['record' => $audit->id])->assertSuccessful();
        Livewire::test(ViewAedAudit::class, ['record' => $audit->id])->assertSuccessful();
    }

    public function test_creating_an_audit_dispatches_report_email_to_warehouse_with_pdf(): void
    {
        Mail::fake();

        $location = CustomerLocation::factory()->create();
        $device = AedDevice::factory()->create(['customer_location_id' => $location->id]);

        Livewire::test(CreateAedAudit::class)
            ->fillForm([
                'aed_device_id' => $device->id,
                'audit_date' => '2026-05-10',
                'joules_test_result' => 'PASS',
                'auditor_user_id' => $this->superAdmin->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AedAudit::class, [
            'aed_device_id' => $device->id,
            'joules_test_result' => 'PASS',
        ]);

        Mail::assertSent(ReportMail::class, function (ReportMail $mail) use ($device) {
            return str_contains($mail->mailSubject, $device->serial)
                && $mail->pdfBytes !== null
                && str_starts_with($mail->pdfBytes, '%PDF');
        });
    }

    public function test_editing_an_audit_does_not_resend_warehouse_email(): void
    {
        Mail::fake();

        $audit = AedAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        Livewire::test(EditAedAudit::class, ['record' => $audit->id])
            ->fillForm(['joules_test_result' => 'FAIL'])
            ->call('save')
            ->assertHasNoFormErrors();

        Mail::assertNothingSent();
    }

    public function test_consumables_snapshot_is_attached_to_audit(): void
    {
        Mail::fake();

        $device = AedDevice::factory()->create();
        $batteryNow = AedConsumable::factory()->create(['aed_device_id' => $device->id, 'kind' => 'battery', 'replaced_at' => null]);
        $padsNow = AedConsumable::factory()->create(['aed_device_id' => $device->id, 'kind' => 'pads', 'replaced_at' => null]);
        // A replaced consumable that should NOT appear as current.
        AedConsumable::factory()->create(['aed_device_id' => $device->id, 'kind' => 'battery', 'replaced_at' => now()->subDay()]);

        Livewire::test(CreateAedAudit::class)
            ->fillForm([
                'aed_device_id' => $device->id,
                'audit_date' => '2026-05-10',
                'joules_test_result' => 'PASS',
                'auditor_user_id' => $this->superAdmin->id,
                'consumables_at_time_of_audit' => [$batteryNow->id, $padsNow->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $audit = AedAudit::query()->where('aed_device_id', $device->id)->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame(2, $audit->consumablesAtTimeOfAudit()->count());
    }
}
