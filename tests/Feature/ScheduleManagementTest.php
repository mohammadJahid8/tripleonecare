<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Resources\Schedules\Pages\EditSchedule;
use App\Models\Region;
use App\Models\Schedule;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $instructor;

    protected Region $region;

    protected function setUp(): void
    {
        parent::setUp();

        config(['audit.console' => true]);

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->region = Region::factory()->create(['name' => 'Test Region']);

        $this->instructor = User::factory()->create(['region_id' => $this->region->id]);
        $this->instructor->assignRole(CanonicalRoles::TRAINER);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->actingAs($this->superAdmin);
    }

    public function test_can_create_schedule_via_resource(): void
    {
        Livewire::test(CreateSchedule::class)
            ->fillForm([
                'title' => 'CPR Training',
                'instructor_id' => $this->instructor->id,
                'region_id' => $this->region->id,
                'starts_at' => '2026-06-01 09:00',
                'ends_at' => '2026-06-01 12:00',
                'location' => 'Cape Town HQ',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Schedule::class, [
            'title' => 'CPR Training',
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
        ]);
    }

    public function test_conflict_detection_blocks_overlapping_schedule(): void
    {
        Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'starts_at' => '2026-06-01 09:00',
            'ends_at' => '2026-06-01 12:00',
            'title' => 'First Aid',
        ]);

        Livewire::test(CreateSchedule::class)
            ->fillForm([
                'title' => 'Overlapping Session',
                'instructor_id' => $this->instructor->id,
                'region_id' => $this->region->id,
                'starts_at' => '2026-06-01 11:00',
                'ends_at' => '2026-06-01 13:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['ends_at']);
    }

    public function test_non_overlapping_schedule_for_same_instructor_is_allowed(): void
    {
        Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'starts_at' => '2026-06-01 09:00',
            'ends_at' => '2026-06-01 12:00',
        ]);

        Livewire::test(CreateSchedule::class)
            ->fillForm([
                'title' => 'Afternoon Session',
                'instructor_id' => $this->instructor->id,
                'region_id' => $this->region->id,
                'starts_at' => '2026-06-01 13:00',
                'ends_at' => '2026-06-01 16:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_editing_a_schedule_does_not_self_conflict(): void
    {
        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'starts_at' => '2026-06-01 09:00',
            'ends_at' => '2026-06-01 12:00',
        ]);

        Livewire::test(EditSchedule::class, ['record' => $schedule->id])
            ->fillForm([
                'starts_at' => '2026-06-01 09:30',
                'ends_at' => '2026-06-01 12:30',
            ])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_cross_region_helper_detects_mismatch(): void
    {
        $otherRegion = Region::factory()->create();

        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $otherRegion->id,
        ]);

        $schedule->load('instructor');

        $this->assertTrue($schedule->isCrossRegion());
    }

    public function test_schedule_audit_records_cross_region_override_changes(): void
    {
        $schedule = Schedule::factory()->create([
            'instructor_id' => $this->instructor->id,
            'region_id' => $this->region->id,
            'cross_region_override' => false,
        ]);

        $schedule->update(['cross_region_override' => true]);

        $latestAudit = $schedule->audits()->latest('id')->first();

        $this->assertNotNull($latestAudit);
        $this->assertSame('updated', $latestAudit->event);
        $this->assertArrayHasKey('cross_region_override', $latestAudit->new_values);
    }
}
