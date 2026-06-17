<?php

namespace Tests\Feature\Authorization;

use App\Authorization\CanonicalRoles;
use App\Models\Role;
use App\Models\User;
use App\Policies\RolePolicy;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RoleHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);
    }

    public function test_canonical_role_cannot_be_renamed(): void
    {
        $role = Role::where('name', CanonicalRoles::SUPER_ADMIN)->firstOrFail();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot rename canonical role');

        $role->update(['name' => 'god_mode']);
    }

    public function test_canonical_role_cannot_be_deleted(): void
    {
        $role = Role::where('name', CanonicalRoles::MANAGEMENT)->firstOrFail();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot delete canonical role');

        $role->delete();
    }

    public function test_non_canonical_role_can_be_renamed_and_deleted(): void
    {
        $role = Role::create(['name' => 'temp_test_role', 'guard_name' => 'web']);

        $role->update(['name' => 'temp_renamed']);
        $this->assertSame('temp_renamed', $role->fresh()->name);

        $role->delete();
        $this->assertNull(Role::where('name', 'temp_renamed')->first());
    }

    public function test_canonical_role_can_still_have_permissions_synced(): void
    {
        $role = Role::where('name', CanonicalRoles::TRAINER)->firstOrFail();
        $original = $role->permissions->pluck('name')->sort()->values()->all();

        $role->syncPermissions($original);

        $this->assertSame($original, $role->fresh()->permissions->pluck('name')->sort()->values()->all());
    }

    public function test_role_policy_denies_delete_for_canonical_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $role = Role::where('name', CanonicalRoles::NSO_ADMIN)->firstOrFail();
        $policy = new RolePolicy;

        $this->assertFalse($policy->delete($admin, $role));
    }

    public function test_role_policy_allows_delete_for_non_canonical_role(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $role = Role::create(['name' => 'temp_role', 'guard_name' => 'web']);
        $policy = new RolePolicy;

        $this->assertTrue($policy->delete($admin, $role));
    }

    public function test_role_policy_allows_update_for_all_roles_so_perms_can_be_managed(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $canonical = Role::where('name', CanonicalRoles::TRAINER)->firstOrFail();
        $custom = Role::create(['name' => 'temp_role_2', 'guard_name' => 'web']);
        $policy = new RolePolicy;

        $this->assertTrue($policy->update($admin, $canonical));
        $this->assertTrue($policy->update($admin, $custom));
    }
}
