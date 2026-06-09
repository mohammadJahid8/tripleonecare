<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Filament\Pages\FakDashboard;
use App\Filament\Widgets\FakKitTypeChartWidget;
use App\Filament\Widgets\FakRecentAuditsWidget;
use App\Filament\Widgets\FakStatsWidget;
use App\Filament\Widgets\FakUpcomingAuditsWidget;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FakDashboardWidgetsTest extends TestCase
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

    public function test_fak_stats_widget_renders(): void
    {
        $instance = KitInstance::factory()->create();
        $audit = KitAudit::factory()->create(['kit_instance_id' => $instance->id]);
        KitAuditItem::factory()->create([
            'kit_audit_id' => $audit->id,
            'action' => 'requires_warehouse_replacement',
        ]);

        Livewire::test(FakStatsWidget::class)->assertOk();
    }

    public function test_fak_upcoming_widget_renders(): void
    {
        $instance = KitInstance::factory()->create();
        KitAudit::factory()->create([
            'kit_instance_id' => $instance->id,
            'audit_date' => now()->subDays(10)->toDateString(),
            'next_audit_date' => now()->addDays(30)->toDateString(),
        ]);

        Livewire::test(FakUpcomingAuditsWidget::class)->assertOk();
    }

    public function test_fak_recent_widget_renders(): void
    {
        $instance = KitInstance::factory()->create();
        KitAudit::factory()->create(['kit_instance_id' => $instance->id]);

        Livewire::test(FakRecentAuditsWidget::class)->assertOk();
    }

    public function test_fak_kit_type_chart_renders(): void
    {
        KitInstance::factory()->count(3)->create();

        Livewire::test(FakKitTypeChartWidget::class)->assertOk();
    }

    public function test_dashboard_page_renders(): void
    {
        Livewire::test(FakDashboard::class)->assertOk();
    }

    public function test_dashboard_can_access_returns_true_for_super_admin(): void
    {
        $this->assertTrue(FakDashboard::canAccess());
    }

    public function test_dashboard_can_access_returns_false_for_unauthorised_user(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other);

        $this->assertFalse(FakDashboard::canAccess());
    }
}
