<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Resources\Regions\Pages\CreateRegion;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Department;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->superAdmin = User::factory()->create(['is_active' => true]);
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->actingAs($this->superAdmin);
    }

    public function test_inactive_user_cannot_access_panel(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $user->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_active_user_with_role_can_access_panel(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_can_create_user_via_resource_with_role_assignment(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Jane Employee',
                'email' => 'jane@example.com',
                'phone' => '+27 11 555 0100',
                'is_active' => true,
                'roles' => [Role::where('name', CanonicalRoles::TRAINER)->first()->id],
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertSame('Jane Employee', $user->name);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole(CanonicalRoles::TRAINER));
    }

    public function test_can_edit_user_to_toggle_active_and_change_roles(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole(CanonicalRoles::OFFICE_ADMIN);

        Livewire::test(EditUser::class, ['record' => $user->id])
            ->fillForm([
                'is_active' => false,
                'roles' => [Role::where('name', CanonicalRoles::TRAINER)->first()->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertFalse($user->is_active);
        $this->assertTrue($user->hasRole(CanonicalRoles::TRAINER));
        $this->assertFalse($user->hasRole(CanonicalRoles::OFFICE_ADMIN));
    }

    public function test_user_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Conflict',
                'email' => 'taken@example.com',
                'is_active' => true,
                'password' => 'secret-password',
                'password_confirmation' => 'secret-password',
            ])
            ->call('create')
            ->assertHasFormErrors(['email']);
    }

    public function test_can_create_department(): void
    {
        Livewire::test(CreateDepartment::class)
            ->fillForm(['name' => 'Engineering'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Department::class, ['name' => 'Engineering']);
    }

    public function test_can_create_region_with_color(): void
    {
        Livewire::test(CreateRegion::class)
            ->fillForm([
                'name' => 'Test Region',
                'color' => '#abcdef',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Region::class, [
            'name' => 'Test Region',
            'color' => '#abcdef',
        ]);
    }
}
