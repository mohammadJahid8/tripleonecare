<?php

namespace Tests\Feature\Authorization;

use App\Authorization\CanonicalPermissions;
use App\Authorization\CanonicalRoles;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_all_canonical_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        foreach (CanonicalPermissions::all() as $name) {
            $this->assertTrue(
                Permission::where('name', $name)->exists(),
                "Permission [{$name}] was not seeded."
            );
        }
    }

    public function test_it_creates_all_canonical_roles_with_correct_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        foreach (CanonicalRoles::defaultPermissions() as $roleName => $expected) {
            $role = Role::where('name', $roleName)->first();
            $this->assertNotNull($role, "Role [{$roleName}] was not seeded.");

            $actual = $role->permissions->pluck('name')->sort()->values()->all();
            sort($expected);
            $this->assertSame($expected, $actual, "Role [{$roleName}] permissions mismatch.");
        }
    }

    public function test_it_is_idempotent(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(
            count(CanonicalPermissions::all()),
            Permission::count(),
        );
    }
}
