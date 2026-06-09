<?php

namespace Tests\Feature\Authorization;

use App\Authorization\CanonicalRoles;
use App\Models\Reimbursement;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnedByUserScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_employee_only_sees_own_records(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole(CanonicalRoles::EMPLOYEE);
        $other = User::factory()->create();

        Reimbursement::factory()->for($employee)->create();
        Reimbursement::factory()->for($other)->create();
        Reimbursement::factory()->for($other)->create();

        $this->actingAs($employee);
        $this->assertSame(1, Reimbursement::query()->count());
    }

    public function test_non_employee_with_global_view_sees_all(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        Reimbursement::factory()->for($employee)->create();
        Reimbursement::factory()->for($other)->create();

        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::NATIONAL_MANAGEMENT);
        $this->actingAs($admin);

        $this->assertSame(2, Reimbursement::query()->count());
    }
}
