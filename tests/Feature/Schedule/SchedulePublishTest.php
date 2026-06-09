<?php

namespace Tests\Feature\Schedule;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Schedules\Pages\EditSchedule;
use App\Models\Region;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\SchedulePublished;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class SchedulePublishTest extends TestCase
{
    use RefreshDatabase;

    protected Region $region;

    protected User $instructor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->region = Region::factory()->create();
        $this->instructor = User::factory()->create(['region_id' => $this->region->id]);
        $this->instructor->assignRole(CanonicalRoles::TRAINER);
    }

    public function test_publish_sets_published_at_and_dispatches_notification(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['region_id' => $this->region->id]);
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'published_at' => null,
        ]);

        $this->actingAs($admin);

        Livewire::test(EditSchedule::class, ['record' => $schedule->id])
            ->callAction('publish');

        $this->assertNotNull($schedule->fresh()->published_at);
        Notification::assertSentTo($this->instructor, SchedulePublished::class);
    }

    public function test_publish_action_hidden_once_published(): void
    {
        $admin = User::factory()->create(['region_id' => $this->region->id]);
        $admin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'published_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditSchedule::class, ['record' => $schedule->id])
            ->assertActionHidden('publish');
    }

    public function test_user_without_publish_permission_cannot_publish(): void
    {
        Notification::fake();

        // User who can edit schedules (so the edit page renders) but does
        // not have the PUBLISH_SCHEDULE permission.
        $editor = User::factory()->create(['region_id' => $this->region->id]);
        $editor->givePermissionTo([
            'ViewAny:Schedule',
            'View:Schedule',
            'Update:Schedule',
        ]);

        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'published_at' => null,
        ]);

        $this->actingAs($editor);

        Livewire::test(EditSchedule::class, ['record' => $schedule->id])
            ->assertActionHidden('publish');

        $this->assertNull($schedule->fresh()->published_at);
        Notification::assertNotSentTo($this->instructor, SchedulePublished::class);
    }
}
