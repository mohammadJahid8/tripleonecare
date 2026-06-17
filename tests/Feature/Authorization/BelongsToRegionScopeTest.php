<?php

namespace Tests\Feature\Authorization;

use App\Authorization\CanonicalRoles;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BelongsToRegionScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_with_bypass_permission_sees_all_regions(): void
    {
        $r1 = Region::factory()->create();
        $r2 = Region::factory()->create();
        $u1 = User::factory()->create(['region_id' => $r1->id]);
        User::factory()->create(['region_id' => $r2->id]);

        $admin = User::factory()->create(['region_id' => $r1->id]);
        $admin->assignRole(CanonicalRoles::MANAGEMENT);
        $this->actingAs($admin);

        $this->assertSame(3, User::query()->count());
    }

    public function test_user_without_bypass_permission_sees_only_own_region(): void
    {
        $r1 = Region::factory()->create();
        $r2 = Region::factory()->create();
        User::factory()->create(['region_id' => $r1->id]);
        User::factory()->create(['region_id' => $r2->id]);

        // Trainer has no bypass-region-scope permission, so it is region-scoped.
        $staff = User::factory()->create(['region_id' => $r1->id]);
        $staff->assignRole(CanonicalRoles::TRAINER);
        $this->actingAs($staff);

        $count = User::query()->count();
        $this->assertSame(2, $count, "Expected only users in region {$r1->id}.");
    }
}
