<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Models\Region;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\ScheduleAssigned;
use App\Notifications\ScheduleChanged;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ScheduleNotificationTest extends TestCase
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

    public function test_creating_schedule_dispatches_assigned_to_instructor(): void
    {
        Notification::fake();

        Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
        ]);

        Notification::assertSentTo($this->instructor, ScheduleAssigned::class);
    }

    public function test_changing_instructor_dispatches_assigned_to_new_instructor(): void
    {
        Notification::fake();

        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
        ]);

        $newInstructor = User::factory()->create();
        $newInstructor->assignRole(CanonicalRoles::TRAINER);

        Notification::fake();
        $schedule->update(['instructor_id' => $newInstructor->id]);

        Notification::assertSentTo($newInstructor, ScheduleAssigned::class);
        Notification::assertNotSentTo($this->instructor, ScheduleAssigned::class);
    }

    public function test_changing_time_dispatches_changed_notification(): void
    {
        Notification::fake();

        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'starts_at' => '2026-06-01 09:00',
            'ends_at' => '2026-06-01 12:00',
        ]);

        Notification::fake();
        $schedule->update([
            'starts_at' => '2026-06-01 10:00',
            'ends_at' => '2026-06-01 13:00',
        ]);

        Notification::assertSentTo($this->instructor, ScheduleChanged::class, function (ScheduleChanged $notification): bool {
            return array_key_exists('starts_at', $notification->changes)
                && array_key_exists('ends_at', $notification->changes);
        });
    }

    public function test_changing_only_notes_does_not_dispatch_change_notification(): void
    {
        Notification::fake();

        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'notes' => 'Old notes',
        ]);

        Notification::fake();
        $schedule->update(['notes' => 'New notes']);

        Notification::assertNothingSentTo($this->instructor);
    }
}
