<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            ShieldSeeder::class,
        ]);
    }

    public function test_role_seeder_creates_six_canonical_roles(): void
    {
        $expected = [
            CanonicalRoles::SUPER_ADMIN,
            CanonicalRoles::NATIONAL_MANAGEMENT,
            CanonicalRoles::REGIONAL_MANAGEMENT,
            CanonicalRoles::OFFICE_ADMIN,
            CanonicalRoles::TRAINER,
            CanonicalRoles::EMPLOYEE,
        ];

        foreach ($expected as $name) {
            $this->assertTrue(
                Role::where('name', $name)->where('guard_name', 'web')->exists(),
                "Missing role: {$name}",
            );
        }
    }

    public function test_super_admin_has_all_shield_permissions(): void
    {
        $superAdmin = Role::where('name', CanonicalRoles::SUPER_ADMIN)->first();
        $totalPermissions = Permission::count();

        $this->assertGreaterThan(0, $totalPermissions);
        $this->assertSame($totalPermissions, $superAdmin->permissions()->count());
    }

    public function test_user_with_role_can_access_admin_panel(): void
    {
        $user = User::factory()->create();
        $user->assignRole(CanonicalRoles::OFFICE_ADMIN);

        $panel = Filament::getPanel('admin');

        $this->assertTrue($user->canAccessPanel($panel));
    }

    public function test_user_without_any_role_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();
        $panel = Filament::getPanel('admin');

        $this->assertFalse($user->canAccessPanel($panel));
    }

    public function test_user_is_auditable_and_audit_records_changes(): void
    {
        config(['audit.console' => true]);

        $user = User::factory()->create(['name' => 'Original']);
        $user->update(['name' => 'Updated']);

        $this->assertSame(2, $user->audits()->count());
        $this->assertSame('Updated', $user->audits()->latest('id')->first()->new_values['name']);
    }
}
