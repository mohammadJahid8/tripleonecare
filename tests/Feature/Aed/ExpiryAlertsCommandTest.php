<?php

namespace Tests\Feature\Aed;

use App\Mail\ReportMail;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use App\Models\CustomerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExpiryAlertsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_email_when_no_consumables_expiring(): void
    {
        Mail::fake();
        $location = CustomerLocation::factory()->create();
        $device = AedDevice::factory()->create(['customer_location_id' => $location->id]);
        AedConsumable::factory()->for($device, 'device')->create([
            'kind' => 'battery',
            'expiry_date' => now()->addYear()->toDateString(),
        ]);

        $this->artisan('aed:expiry-alerts')->assertSuccessful();

        Mail::assertNotSent(ReportMail::class);
    }

    public function test_email_sent_for_expiring_consumables(): void
    {
        Mail::fake();
        config()->set('triplecare.notifications.admin', 'admin-test@triplecare.co.nz');

        $location = CustomerLocation::factory()->create();
        $device = AedDevice::factory()->create(['customer_location_id' => $location->id]);
        AedConsumable::factory()->for($device, 'device')->create([
            'kind' => 'battery',
            'expiry_date' => now()->addDays(15)->toDateString(),
        ]);

        $this->artisan('aed:expiry-alerts')->assertSuccessful();

        Mail::assertSent(ReportMail::class, fn (ReportMail $m): bool => $m->hasTo('admin-test@triplecare.co.nz'));
    }

    public function test_replaced_consumables_are_excluded(): void
    {
        Mail::fake();
        $location = CustomerLocation::factory()->create();
        $device = AedDevice::factory()->create(['customer_location_id' => $location->id]);
        AedConsumable::factory()->for($device, 'device')->create([
            'kind' => 'battery',
            'expiry_date' => now()->addDays(15)->toDateString(),
            'replaced_at' => now()->subDay(),
        ]);

        $this->artisan('aed:expiry-alerts')->assertSuccessful();

        Mail::assertNotSent(ReportMail::class);
    }

    public function test_dry_run_does_not_send(): void
    {
        Mail::fake();
        $location = CustomerLocation::factory()->create();
        $device = AedDevice::factory()->create(['customer_location_id' => $location->id]);
        AedConsumable::factory()->for($device, 'device')->create([
            'kind' => 'battery',
            'expiry_date' => now()->addDays(15)->toDateString(),
        ]);

        $this->artisan('aed:expiry-alerts --dry-run')->assertSuccessful();

        Mail::assertNotSent(ReportMail::class);
    }
}
