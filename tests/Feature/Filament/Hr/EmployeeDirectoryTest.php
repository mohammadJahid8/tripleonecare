<?php

namespace Tests\Feature\Filament\Hr;

use App\Authorization\CanonicalRoles;
use App\Enums\OnboardingStatus;
use App\Enums\UserType;
use App\Filament\Hr\Resources\Employees\EmployeeResource;
use App\Filament\Hr\Resources\Employees\Pages\ListEmployees;
use App\Filament\Hr\Resources\Employees\Pages\ViewEmployee;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeDirectoryTest extends TestCase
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

    public function test_directory_lists_only_onboarded_users(): void
    {
        $onboarded = User::factory()->create([
            'name' => 'Onboarded Person',
            'user_type' => UserType::Employee,
            'onboarding_status' => OnboardingStatus::Onboarded,
        ]);

        $pending = User::factory()->create([
            'name' => 'Pending Person',
            'user_type' => UserType::Employee,
            'onboarding_status' => OnboardingStatus::Pending,
        ]);

        Livewire::test(ListEmployees::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$onboarded])
            ->assertCanNotSeeTableRecords([$pending]);
    }

    public function test_a_user_appears_once_onboarding_status_becomes_onboarded(): void
    {
        $user = User::factory()->create([
            'user_type' => UserType::Employee,
            'onboarding_status' => OnboardingStatus::Pending,
        ]);

        Livewire::test(ListEmployees::class)
            ->assertCanNotSeeTableRecords([$user]);

        $user->update(['onboarding_status' => OnboardingStatus::Onboarded]);

        Livewire::test(ListEmployees::class)
            ->assertCanSeeTableRecords([$user]);
    }

    public function test_view_page_renders_for_an_onboarded_employee(): void
    {
        $employee = User::factory()->create([
            'user_type' => UserType::Employee,
            'onboarding_status' => OnboardingStatus::Onboarded,
        ]);

        Livewire::test(ViewEmployee::class, ['record' => $employee->getRouteKey()])
            ->assertSuccessful();
    }

    public function test_nso_admin_can_view_employees_and_their_teaching_authorisation(): void
    {
        $nsoAdmin = User::factory()->create(['user_type' => UserType::Employee]);
        $nsoAdmin->assignRole(CanonicalRoles::NSO_ADMIN);

        $employee = User::factory()->create([
            'name' => 'Trainer Jane',
            'user_type' => UserType::Employee,
            'onboarding_status' => OnboardingStatus::Onboarded,
        ]);
        $course = Course::factory()->create(['name' => 'First Aid', 'level' => 'Level 1']);
        $employee->authorisedCourses()->attach($course);

        $this->actingAs($nsoAdmin);

        $this->assertTrue(EmployeeResource::canViewAny());

        Livewire::test(ListEmployees::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$employee]);

        // The detail view shows their teaching authorisation (read-only).
        Livewire::test(ViewEmployee::class, ['record' => $employee->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('First Aid (Level 1)');

        // NSO Admin is read-only: can view but not edit.
        $this->assertFalse(EmployeeResource::canEdit($employee));
    }

    public function test_role_without_hr_view_cannot_see_employees_directory(): void
    {
        $trainer = User::factory()->create(['user_type' => UserType::Employee]);
        $trainer->assignRole(CanonicalRoles::TRAINER);

        $this->actingAs($trainer);

        $this->assertFalse(EmployeeResource::canViewAny());
    }
}
