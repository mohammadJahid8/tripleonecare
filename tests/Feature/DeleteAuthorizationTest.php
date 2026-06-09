<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Departments\Pages\ListDepartments;
use App\Models\Department;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeleteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);
    }

    public function test_super_admin_sees_delete_action_in_table(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);

        $department = Department::factory()->create();

        Livewire::test(ListDepartments::class)
            ->assertActionVisible(TestAction::make('delete')->table($department));
    }

    public function test_role_without_delete_permission_does_not_see_delete_action(): void
    {
        $sales = User::factory()->create();
        $sales->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $salesRole = Role::query()->where('name', CanonicalRoles::OFFICE_ADMIN)->firstOrFail();
        $viewAny = Permission::query()->where('name', 'ViewAny:Department')->firstOrFail();
        $view = Permission::query()->where('name', 'View:Department')->firstOrFail();
        $salesRole->givePermissionTo([$viewAny, $view]);

        $this->actingAs($sales);

        $department = Department::factory()->create();

        Livewire::test(ListDepartments::class)
            ->assertActionHidden(TestAction::make('delete')->table($department));
    }

    public function test_role_with_delete_permission_sees_delete_action(): void
    {
        $manager = User::factory()->create();
        $manager->assignRole(CanonicalRoles::NATIONAL_MANAGEMENT);

        $managementRole = Role::query()->where('name', CanonicalRoles::NATIONAL_MANAGEMENT)->firstOrFail();
        $managementRole->givePermissionTo([
            Permission::query()->where('name', 'ViewAny:Department')->firstOrFail(),
            Permission::query()->where('name', 'View:Department')->firstOrFail(),
            Permission::query()->where('name', 'Delete:Department')->firstOrFail(),
        ]);

        $this->actingAs($manager);

        $department = Department::factory()->create();

        Livewire::test(ListDepartments::class)
            ->assertActionVisible(TestAction::make('delete')->table($department));
    }
}
