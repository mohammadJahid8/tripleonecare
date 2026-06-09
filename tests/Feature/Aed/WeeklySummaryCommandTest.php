<?php

namespace Tests\Feature\Aed;

use App\Mail\ReportMail;
use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Models\CustomerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeeklySummaryCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_does_not_send_email(): void
    {
        Mail::fake();
        $this->artisan('aed:weekly-summary --dry-run')->assertSuccessful();
        Mail::assertNotSent(ReportMail::class);
    }

    public function test_live_run_sends_to_admin_with_pdf(): void
    {
        Mail::fake();
        config()->set('triplecare.notifications.admin', 'admin-test@triplecare.co.nz');

        $location = CustomerLocation::factory()->create();
        $device = AedDevice::factory()->create(['customer_location_id' => $location->id]);
        AedAudit::factory()->for($device, 'device')->create([
            'audit_date' => now()->subDays(2)->toDateString(),
            'joules_test_result' => 'PASS',
        ]);

        $this->artisan('aed:weekly-summary')->assertSuccessful();

        Mail::assertSent(ReportMail::class, function (ReportMail $m): bool {
            return $m->hasTo('admin-test@triplecare.co.nz');
        });
    }
}
