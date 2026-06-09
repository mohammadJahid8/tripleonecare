<?php

namespace Tests\Feature\Aed;

use App\Enums\AedTestResult;
use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Models\AedTest;
use App\Models\CustomerLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MigrateLegacyAedTestsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_device_per_unique_serial_and_an_audit_per_test_row(): void
    {
        $location = CustomerLocation::factory()->create();
        $user = User::factory()->create();

        AedTest::factory()->create([
            'tested_by' => $user->id,
            'aed_serial' => 'AED-100',
            'customer_location_id' => $location->id,
            'tested_at' => '2026-01-15',
            'next_test_due' => '2027-01-15',
            'result' => AedTestResult::Pass,
            'notes' => 'first',
        ]);
        AedTest::factory()->create([
            'tested_by' => $user->id,
            'aed_serial' => 'AED-100',
            'customer_location_id' => $location->id,
            'tested_at' => '2026-04-20',
            'result' => AedTestResult::Pass,
            'notes' => 'second',
        ]);
        AedTest::factory()->create([
            'tested_by' => $user->id,
            'aed_serial' => 'AED-200',
            'customer_location_id' => $location->id,
            'tested_at' => '2026-03-10',
            'result' => AedTestResult::Fail,
        ]);

        $this->artisan('aed:migrate-legacy')->assertSuccessful();

        $this->assertSame(2, AedDevice::count());
        $this->assertSame(3, AedAudit::count());

        $device100 = AedDevice::where('serial', 'AED-100')->firstOrFail();
        $this->assertCount(2, $device100->aedAudits);
        $this->assertSame('Unknown', $device100->manufacturer);
        $this->assertSame('Unknown', $device100->model);
        $this->assertSame($location->id, $device100->customer_location_id);
    }

    public function test_dry_run_does_not_persist(): void
    {
        $location = CustomerLocation::factory()->create();
        $user = User::factory()->create();
        AedTest::factory()->create([
            'tested_by' => $user->id,
            'aed_serial' => 'AED-300',
            'customer_location_id' => $location->id,
        ]);

        $this->artisan('aed:migrate-legacy', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame(0, AedDevice::count());
        $this->assertSame(0, AedAudit::count());
    }

    public function test_skips_rows_without_serial(): void
    {
        $location = CustomerLocation::factory()->create();
        $user = User::factory()->create();
        AedTest::factory()->create([
            'tested_by' => $user->id,
            'aed_serial' => null,
            'customer_location_id' => $location->id,
        ]);

        $this->artisan('aed:migrate-legacy')->assertSuccessful();

        $this->assertSame(0, AedDevice::count());
        $this->assertSame(0, AedAudit::count());
    }

    public function test_skips_rows_without_customer_location(): void
    {
        $user = User::factory()->create();
        AedTest::factory()->create([
            'tested_by' => $user->id,
            'aed_serial' => 'AED-400',
            'customer_location_id' => null,
        ]);

        $this->artisan('aed:migrate-legacy')->assertSuccessful();

        $this->assertSame(0, AedDevice::count());
        $this->assertSame(0, AedAudit::count());
    }

    public function test_idempotent_does_not_duplicate_devices_on_rerun(): void
    {
        $location = CustomerLocation::factory()->create();
        $user = User::factory()->create();
        AedTest::factory()->create([
            'tested_by' => $user->id,
            'aed_serial' => 'AED-500',
            'customer_location_id' => $location->id,
        ]);

        $this->artisan('aed:migrate-legacy')->assertSuccessful();
        $this->artisan('aed:migrate-legacy')->assertSuccessful();

        $this->assertSame(1, AedDevice::count());
    }
}
