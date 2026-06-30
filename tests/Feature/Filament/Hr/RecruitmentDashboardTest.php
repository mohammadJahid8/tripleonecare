<?php

namespace Tests\Feature\Filament\Hr;

use App\Authorization\CanonicalRoles;
use App\Enums\UserType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecruitmentDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $admin = User::factory()->create(['user_type' => UserType::Admin]);
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);

        Filament::setCurrentPanel('hr');
    }

    public function test_dashboard_renders_with_recruitment_widgets(): void
    {
        Livewire::test(Dashboard::class)
            ->assertSuccessful()
            ->assertSee('Open roles')
            ->assertSee('Recent candidates')
            ->assertSee('Onboarding in progress');
    }
}
