<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Enums\PassFail;
use App\Enums\YesNo;
use App\Filament\Pages\Warehouse\AedTestedQueue;
use App\Filament\Resources\AedAudits\Pages\CreateAedAudit;
use App\Filament\Resources\AedAudits\Pages\EditAedAudit;
use App\Filament\Resources\AedAudits\Pages\ListAedAudits;
use App\Filament\Resources\AedAudits\Pages\ViewAedAudit;
use App\Mail\ReportMail;
use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\User;
use App\Support\AedAuditReport;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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

    /**
     * Minimum required fields to create an audit (creates the device by serial).
     *
     * @return array<string, mixed>
     */
    private function createPayload(string $serial = 'AED-TEST-1'): array
    {
        $contact = Contact::factory()->create();
        $location = CustomerLocation::factory()->create(['contact_id' => $contact->id]);

        return [
            'auditor_user_id' => $this->superAdmin->id,
            'completed_by_user_id' => $this->superAdmin->id,
            'audit_date' => '2026-05-10',
            'device_contact_id' => $contact->id,
            'device_customer_location_id' => $location->id,
            'device_serial' => $serial,
            'device_manufacturer' => 'HeartSine',
            'device_model' => 'Samaritan 350P',
            'overall_test_result' => PassFail::Pass->value,
        ];
    }

    public function test_super_admin_can_render_list_create_view_and_edit_pages(): void
    {
        $audit = AedAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        Livewire::test(ListAedAudits::class)->assertSuccessful();
        Livewire::test(CreateAedAudit::class)->assertSuccessful();
        Livewire::test(EditAedAudit::class, ['record' => $audit->id])->assertSuccessful();
        Livewire::test(ViewAedAudit::class, ['record' => $audit->id])->assertSuccessful();

        // Choosing "Yes" reveals the live-camera photo capture fields.
        Livewire::test(CreateAedAudit::class)
            ->fillForm(['live_camera' => 'yes'])
            ->assertSuccessful();
    }

    public function test_a_captured_photo_is_stored_and_its_path_saved(): void
    {
        Mail::fake();
        Storage::fake('public');

        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

        $payload = array_merge($this->createPayload('AED-PHOTO-1'), [
            'live_camera' => 'yes',
            'joules_photo' => $png,
        ]);

        Livewire::test(CreateAedAudit::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasNoFormErrors();

        $audit = AedAudit::query()->latest('id')->first();
        $this->assertNotNull($audit->joules_photo);
        $this->assertStringStartsWith('aed-audits/', $audit->joules_photo);
        Storage::disk('public')->assertExists($audit->joules_photo);
    }

    public function test_creating_an_audit_dispatches_report_email_to_warehouse_with_pdf(): void
    {
        Mail::fake();

        Livewire::test(CreateAedAudit::class)
            ->fillForm($this->createPayload('AED-EMAIL-1'))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AedAudit::class, ['joules_test_result' => 'PASS']);

        Mail::assertSent(ReportMail::class, function (ReportMail $mail): bool {
            return str_contains($mail->mailSubject, 'AED-EMAIL-1')
                && $mail->pdfBytes !== null
                && str_starts_with($mail->pdfBytes, '%PDF');
        });
    }

    public function test_warehouse_email_view_renders_as_markdown(): void
    {
        $audit = AedAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);
        $audit->loadMissing('device');

        // Forces the mail view to render — would throw "No hint path defined for [mail]"
        // if the markdown components were rendered via plain view().
        $html = (new ReportMail(
            mailSubject: 'AED audit submitted',
            mailView: 'mail.aed.audit-submitted',
            data: ['audit' => $audit, 'device' => $audit->device, 'needsReplacement' => []],
        ))->render();

        $this->assertStringContainsString('AED audit submitted', $html);
    }

    public function test_editing_an_audit_does_not_resend_warehouse_email(): void
    {
        Mail::fake();

        $audit = AedAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        Livewire::test(EditAedAudit::class, ['record' => $audit->id])
            ->fillForm(['recorded_joules' => '200'])
            ->call('save')
            ->assertHasNoFormErrors();

        Mail::assertNothingSent();
    }

    public function test_creating_an_audit_with_expiring_battery_queues_a_consumable(): void
    {
        Mail::fake();

        $payload = array_merge($this->createPayload('AED-BATT-1'), [
            'battery_lot_serial' => 'BATT-LOT-99',
            'battery_expiry_date' => now()->addDays(10)->format('Y-m-d'),
            'battery_expired_or_expiring' => YesNo::Yes->value,
        ]);

        Livewire::test(CreateAedAudit::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AedConsumable::class, [
            'kind' => 'battery',
            'serial' => 'BATT-LOT-99',
            'replaced_at' => null,
        ]);

        // Expiring within 60 days → surfaces in the warehouse consumables queue.
        $this->assertSame(1, AedConsumable::query()
            ->current()
            ->where('kind', 'battery')
            ->whereDate('expiry_date', '<=', now()->addDays(60)->toDateString())
            ->count());
    }

    public function test_additional_pads_create_a_second_pads_consumable(): void
    {
        Mail::fake();

        $payload = array_merge($this->createPayload('AED-PADS-1'), [
            'pads_lot_no' => 'PADS-A',
            'pads_expiry_date' => now()->addMonths(6)->format('Y-m-d'),
            'additional_pads' => YesNo::Yes->value,
            'additional_pads_lot_no' => 'PADS-B',
            'additional_pads_expiry_date' => now()->addMonths(8)->format('Y-m-d'),
        ]);

        Livewire::test(CreateAedAudit::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(AedAudit::class, ['additional_pads' => 'yes', 'additional_pads_lot_no' => 'PADS-B']);
        $this->assertDatabaseHas(AedConsumable::class, ['kind' => 'pads', 'serial' => 'PADS-A']);
        $this->assertDatabaseHas(AedConsumable::class, ['kind' => 'pads', 'serial' => 'PADS-B']);
        $this->assertSame(2, AedConsumable::query()->where('kind', 'pads')->count());
    }

    public function test_audit_pdf_report_can_be_generated(): void
    {
        $audit = AedAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        $this->assertStringStartsWith('%PDF', AedAuditReport::bytes($audit));
    }

    public function test_non_admin_audit_is_attributed_to_the_logged_in_user(): void
    {
        Mail::fake();

        $tech = User::factory()->create();
        $tech->assignRole(CanonicalRoles::TRAINER);
        $tech->givePermissionTo(['ViewAny:AedAudit', 'View:AedAudit', 'Create:AedAudit']);
        $this->actingAs($tech);

        // Non-admins don't see the technician / completed-by selectors; the server
        // records the audit against the logged-in user.
        $payload = $this->createPayload('AED-ATTR-1');
        unset($payload['auditor_user_id'], $payload['completed_by_user_id']);

        Livewire::test(CreateAedAudit::class)
            ->fillForm($payload)
            ->call('create')
            ->assertHasNoFormErrors();

        $audit = AedAudit::query()->latest('id')->first();
        $this->assertSame($tech->id, $audit->auditor_user_id);
        $this->assertSame($tech->id, $audit->completed_by_user_id);
    }

    public function test_completed_audit_is_pending_billing_and_can_be_marked_billed(): void
    {
        $audit = AedAudit::factory()->create(['auditor_user_id' => $this->superAdmin->id]);

        $this->assertNull($audit->billed_at);

        Livewire::test(AedTestedQueue::class)
            ->assertCanSeeTableRecords([$audit])
            ->callAction(TestAction::make('markBilled')->table($audit));

        $this->assertNotNull($audit->fresh()->billed_at);

        // Drops out of the billing queue once billed.
        Livewire::test(AedTestedQueue::class)->assertCanNotSeeTableRecords([$audit]);
    }
}
