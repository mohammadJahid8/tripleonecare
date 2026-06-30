<?php

namespace Tests\Feature\Filament;

use App\Authorization\CanonicalRoles;
use App\Enums\UserType;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeachingAuthorisationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->admin = User::factory()->create(['user_type' => UserType::Admin]);
        $this->admin->assignRole(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($this->admin);

        Filament::setCurrentPanel('admin');
    }

    public function test_authorised_courses_relationship_is_bidirectional(): void
    {
        $employee = User::factory()->create(['user_type' => UserType::Employee]);
        $course = Course::factory()->create(['name' => 'First Aid', 'level' => 'Level 3']);

        $employee->authorisedCourses()->attach($course);

        $this->assertTrue($employee->fresh()->authorisedCourses->contains($course));
        $this->assertTrue($course->fresh()->authorisedInstructors->contains($employee));
        $this->assertSame('Level 3', $course->level);
    }

    public function test_admin_can_define_courses_an_employee_is_authorised_to_teach(): void
    {
        $employee = User::factory()->create(['user_type' => UserType::Employee]);
        $level1 = Course::factory()->create(['name' => 'First Aid', 'level' => 'Level 1', 'is_active' => true]);
        $level2 = Course::factory()->create(['name' => 'CPR', 'level' => 'Level 2', 'is_active' => true]);

        Livewire::test(EditUser::class, ['record' => $employee->id])
            ->fillForm(['authorisedCourses' => [$level1->id, $level2->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing(
            [$level1->id, $level2->id],
            $employee->fresh()->authorisedCourses->pluck('id')->all(),
        );
    }

    public function test_authorisations_can_be_revoked(): void
    {
        $employee = User::factory()->create(['user_type' => UserType::Employee]);
        $keep = Course::factory()->create(['is_active' => true]);
        $remove = Course::factory()->create(['is_active' => true]);
        $employee->authorisedCourses()->attach([$keep->id, $remove->id]);

        Livewire::test(EditUser::class, ['record' => $employee->id])
            ->fillForm(['authorisedCourses' => [$keep->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing(
            [$keep->id],
            $employee->fresh()->authorisedCourses->pluck('id')->all(),
        );
    }
}
