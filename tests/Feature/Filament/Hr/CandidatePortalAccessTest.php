<?php

namespace Tests\Feature\Filament\Hr;

use App\Enums\OnboardingStatus;
use App\Enums\UserType;
use App\Filament\Hr\Resources\Employees\EmployeeResource;
use App\Filament\Hr\Resources\Employees\Pages\EditEmployee;
use App\Filament\Hr\Widgets\MyOnboardingWidget;
use App\Filament\Hr\Widgets\RecruitmentStatsWidget;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CandidatePortalAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        // Quality Assurance is an ad-hoc role (not canonical); ensure it exists.
        Role::firstOrCreate(['name' => 'quality_assurance', 'guard_name' => 'web']);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user;
    }

    public function test_candidate_portal_access_is_limited_to_the_expected_roles(): void
    {
        $panel = Filament::getPanel('hr');

        foreach (['super_admin', 'management', 'quality_assurance', 'nso_admin', 'trainer'] as $role) {
            $this->assertTrue($this->userWithRole($role)->canAccessPanel($panel), "{$role} should access the candidate portal");
        }

        foreach (['nso_accounts', 'warehouse', 'sales'] as $role) {
            $this->assertFalse($this->userWithRole($role)->canAccessPanel($panel), "{$role} should NOT access the candidate portal");
        }
    }

    public function test_recruitment_dashboard_is_for_managers_and_my_onboarding_is_for_trainers(): void
    {
        $this->actingAs($this->userWithRole('management'));
        $this->assertTrue(RecruitmentStatsWidget::canView());
        $this->assertFalse(MyOnboardingWidget::canView());

        $this->actingAs($this->userWithRole('trainer'));
        $this->assertFalse(RecruitmentStatsWidget::canView());
        $this->assertTrue(MyOnboardingWidget::canView());
    }

    public function test_employee_editing_is_allowed_for_managers_and_qa_but_not_nso_admin(): void
    {
        $employee = User::factory()->create([
            'user_type' => UserType::Employee,
            'onboarding_status' => OnboardingStatus::Onboarded,
        ]);

        $this->actingAs($this->userWithRole('quality_assurance'));
        $this->assertTrue(EmployeeResource::canViewAny());
        $this->assertTrue(EmployeeResource::canEdit($employee));

        $this->actingAs($this->userWithRole('nso_admin'));
        $this->assertTrue(EmployeeResource::canViewAny(), 'nso_admin should view employees');
        $this->assertFalse(EmployeeResource::canEdit($employee), 'nso_admin should be read-only');

        $this->actingAs($this->userWithRole('trainer'));
        $this->assertFalse(EmployeeResource::canViewAny(), 'trainer should not see the employee directory');
    }

    public function test_qa_can_edit_an_employee_record(): void
    {
        $qa = $this->userWithRole('quality_assurance');

        $employee = User::factory()->create([
            'name' => 'Old Name',
            'user_type' => UserType::Employee,
            'onboarding_status' => OnboardingStatus::Onboarded,
        ]);

        $this->actingAs($qa);
        Filament::setCurrentPanel('hr');

        Livewire::test(EditEmployee::class, ['record' => $employee->id])
            ->fillForm(['name' => 'New Name'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('New Name', $employee->fresh()->name);
    }
}
