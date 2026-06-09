<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Pages\AedDashboard;
use App\Filament\Widgets\AedManufacturerChartWidget;
use App\Filament\Widgets\AedRecentTestsWidget;
use App\Filament\Widgets\AedStatsWidget;
use App\Filament\Widgets\AedUpcomingTestsWidget;
use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AedDashboardWidgetsTest extends TestCase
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

    public function test_aed_stats_widget_renders(): void
    {
        $device = AedDevice::factory()->create();
        AedAudit::factory()->create(['aed_device_id' => $device->id]);
        AedConsumable::factory()->create(['aed_device_id' => $device->id]);

        Livewire::test(AedStatsWidget::class)->assertOk();
    }

    public function test_aed_upcoming_widget_renders(): void
    {
        $device = AedDevice::factory()->create();
        AedAudit::factory()->create([
            'aed_device_id' => $device->id,
            'audit_date' => now()->subDays(10)->toDateString(),
            'next_audit_date' => now()->addDays(30)->toDateString(),
        ]);

        Livewire::test(AedUpcomingTestsWidget::class)->assertOk();
    }

    public function test_aed_recent_widget_renders(): void
    {
        $device = AedDevice::factory()->create();
        AedAudit::factory()->create(['aed_device_id' => $device->id]);

        Livewire::test(AedRecentTestsWidget::class)->assertOk();
    }

    public function test_aed_manufacturer_chart_renders(): void
    {
        AedDevice::factory()->count(3)->create();

        Livewire::test(AedManufacturerChartWidget::class)->assertOk();
    }

    public function test_dashboard_page_renders(): void
    {
        Livewire::test(AedDashboard::class)->assertOk();
    }

    public function test_dashboard_can_access_returns_true_for_super_admin(): void
    {
        $this->assertTrue(AedDashboard::canAccess());
    }

    public function test_dashboard_can_access_returns_false_for_unauthorised_user(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other);

        $this->assertFalse(AedDashboard::canAccess());
    }
}
