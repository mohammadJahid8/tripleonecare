<?php

namespace Tests\Feature\Timesheet;

use App\Authorization\CanonicalRoles;
use App\Enums\CostedTo;
use App\Enums\TimesheetStatus;
use App\Filament\Pages\HomeDashboard;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Timesheets\Pages\CreateTimesheet;
use App\Filament\Resources\Timesheets\Pages\ListTimesheets;
use App\Filament\Resources\Timesheets\Pages\ViewTimesheet;
use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Mail\TimesheetCsvReport;
use App\Mail\TimesheetSubmittedNotification;
use App\Models\Course;
use App\Models\Region;
use App\Models\Timesheet;
use App\Models\TimesheetEntry;
use App\Models\User;
use App\Support\TimesheetCsv;
use Database\Seeders\FormsPermissionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TimesheetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, FormsPermissionSeeder::class, ShieldSeeder::class]);

        // Timesheet access is admin-assigned per role (no seeder default). Grant it to
        // every working role for these tests, mirroring an admin enabling it in the editor.
        $timesheetPerms = ['ViewAny:Timesheet', 'View:Timesheet', 'Create:Timesheet', 'Update:Timesheet', 'Delete:Timesheet', 'DeleteAny:Timesheet', 'Restore:Timesheet', 'ForceDelete:Timesheet'];

        foreach (CanonicalRoles::all() as $roleName) {
            if ($roleName === CanonicalRoles::SUPER_ADMIN) {
                continue;
            }

            Role::where('name', $roleName)->first()?->givePermissionTo($timesheetPerms);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function staff(string $role = CanonicalRoles::TRAINER): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_worked_hours_are_computed_server_side(): void
    {
        $entry = TimesheetEntry::factory()->create([
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_minutes' => 30,
        ]);

        // 8h − 30m break = 7.5h
        $this->assertEqualsWithDelta(7.5, (float) $entry->fresh()->worked_hours, 0.001);
    }

    public function test_travel_entry_tracks_time_like_other_categories(): void
    {
        $entry = TimesheetEntry::factory()->create([
            'costed_to' => CostedTo::Travel,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_minutes' => 30,
        ]);

        $entry->refresh();

        // Travel captures start/end time, but break applies to Training/Events only,
        // so the break is cleared and worked hours = the full duration.
        $this->assertNotNull($entry->start_time);
        $this->assertNotNull($entry->end_time);
        $this->assertNull($entry->break_minutes);
        // 8h, no break deduction
        $this->assertEqualsWithDelta(8.0, (float) $entry->worked_hours, 0.001);
    }

    public function test_course_time_is_snapshotted_from_course(): void
    {
        $course = Course::factory()->create(['standard_hours' => 8]);

        $entry = TimesheetEntry::factory()->create(['course_id' => $course->id]);

        $this->assertEqualsWithDelta(8.0, (float) $entry->fresh()->course_hours, 0.001);
    }

    public function test_selecting_submitter_auto_fills_home_costing_from_their_region(): void
    {
        $region = Region::factory()->create();

        $admin = $this->staff(CanonicalRoles::SUPER_ADMIN);
        $report = User::factory()->create(['region_id' => $region->id]);
        $report->assignRole(CanonicalRoles::TRAINER);

        $this->actingAs($admin);

        $component = Livewire::test(CreateTimesheet::class)
            ->set('data.user_id', $report->id);

        $entries = $component->get('data.entries');
        $firstEntry = is_array($entries) ? reset($entries) : [];

        $this->assertEquals($region->id, $firstEntry['region_id'] ?? null);
    }

    public function test_timesheet_access_follows_the_view_any_permission(): void
    {
        $sales = $this->staff(CanonicalRoles::SALES);
        $this->actingAs($sales);

        // Granted by default (FormsPermissionSeeder) → visible.
        $this->assertTrue($sales->can('ViewAny:Timesheet'));
        Livewire::test(ListTimesheets::class)->assertSuccessful();

        // Untick "View Any" for the sales role in the editor → access is removed.
        Role::where('name', CanonicalRoles::SALES)->first()->revokePermissionTo('ViewAny:Timesheet');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertFalse($sales->fresh()->can('ViewAny:Timesheet'));
        Livewire::test(ListTimesheets::class)->assertForbidden();
    }

    public function test_worked_hours_deduct_break_from_duration(): void
    {
        $entry = TimesheetEntry::factory()->create([
            'costed_to' => CostedTo::Training,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_minutes' => 30,
        ]);

        // 8h − 30m break = 7.5h
        $this->assertEqualsWithDelta(7.5, (float) $entry->fresh()->worked_hours, 0.001);
    }

    public function test_non_training_entry_clears_course_fields(): void
    {
        $course = Course::factory()->create(['standard_hours' => 8]);

        $entry = TimesheetEntry::factory()->create([
            'costed_to' => CostedTo::Admin,
            'course_id' => $course->id,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_minutes' => 30,
        ]);

        $entry->refresh();

        $this->assertNull($entry->course_id);
        $this->assertNull($entry->course_hours);
        // Admin is not Training/Events, so break is cleared: worked hours = 8h (no deduction).
        $this->assertNull($entry->break_minutes);
        $this->assertEqualsWithDelta(8.0, (float) $entry->worked_hours, 0.001);
    }

    public function test_staff_can_save_a_draft_then_submit(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff);

        Livewire::test(CreateTimesheet::class)
            ->fillForm([
                'user_id' => $staff->id,
                'entries' => [
                    [
                        'work_date' => '2026-06-05',
                        'costed_to' => CostedTo::Training->value,
                        'start_time' => '09:00',
                        'end_time' => '17:00',
                        'break_minutes' => 30,
                        'comments' => 'Ran a first aid course',
                    ],
                ],
            ])
            ->call('createWithStatus', TimesheetStatus::Draft->value)
            ->assertHasNoFormErrors();

        $timesheet = Timesheet::query()->where('user_id', $staff->id)->latest('id')->firstOrFail();
        $this->assertSame(TimesheetStatus::Draft, $timesheet->status);
        $this->assertNull($timesheet->submitted_at);
        $this->assertSame(1, $timesheet->entries()->count());
        $this->assertEqualsWithDelta(7.5, (float) $timesheet->entries()->first()->worked_hours, 0.001);
    }

    public function test_submitting_marks_the_timesheet_submitted(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff);

        Livewire::test(CreateTimesheet::class)
            ->fillForm([
                'user_id' => $staff->id,
                'entries' => [
                    ['work_date' => '2026-06-05', 'costed_to' => CostedTo::Travel->value, 'start_time' => '08:00', 'end_time' => '12:00'],
                ],
            ])
            ->call('createWithStatus', TimesheetStatus::Submitted->value)
            ->assertHasNoFormErrors();

        $timesheet = Timesheet::query()->where('user_id', $staff->id)->latest('id')->firstOrFail();
        $this->assertSame(TimesheetStatus::Submitted, $timesheet->status);
        $this->assertNotNull($timesheet->submitted_at);
    }

    public function test_overlapping_line_items_on_the_same_date_are_blocked(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff);

        Livewire::test(CreateTimesheet::class)
            ->fillForm([
                'user_id' => $staff->id,
                'entries' => [
                    ['work_date' => '2026-06-05', 'costed_to' => CostedTo::Training->value, 'start_time' => '08:30', 'end_time' => '09:30', 'break_minutes' => 15],
                    ['work_date' => '2026-06-05', 'costed_to' => CostedTo::Travel->value, 'start_time' => '09:00', 'end_time' => '10:00'],
                ],
            ])
            ->call('createWithStatus', TimesheetStatus::Submitted->value)
            ->assertHasFormErrors(['entries']);
    }

    public function test_submitting_a_timesheet_emails_the_assigned_manager(): void
    {
        Mail::fake();

        $manager = $this->staff(CanonicalRoles::MANAGEMENT);
        $staff = User::factory()->create(['direct_manager_id' => $manager->id]);
        $staff->assignRole(CanonicalRoles::TRAINER);
        $this->actingAs($staff);

        Livewire::test(CreateTimesheet::class)
            ->fillForm([
                'user_id' => $staff->id,
                'entries' => [
                    ['work_date' => '2026-06-05', 'costed_to' => CostedTo::Training->value, 'start_time' => '09:00', 'end_time' => '17:00', 'break_minutes' => 30],
                ],
            ])
            ->call('createWithStatus', TimesheetStatus::Submitted->value)
            ->assertHasNoFormErrors();

        Mail::assertSent(TimesheetSubmittedNotification::class, fn (TimesheetSubmittedNotification $mail): bool => $mail->hasTo($manager->email));
    }

    public function test_saving_a_draft_does_not_email_the_manager(): void
    {
        Mail::fake();

        $manager = $this->staff(CanonicalRoles::MANAGEMENT);
        $staff = User::factory()->create(['direct_manager_id' => $manager->id]);
        $staff->assignRole(CanonicalRoles::TRAINER);
        $this->actingAs($staff);

        Livewire::test(CreateTimesheet::class)
            ->fillForm([
                'user_id' => $staff->id,
                'entries' => [
                    ['work_date' => '2026-06-05', 'costed_to' => CostedTo::Training->value, 'start_time' => '09:00', 'end_time' => '17:00', 'break_minutes' => 30],
                ],
            ])
            ->call('createWithStatus', TimesheetStatus::Draft->value)
            ->assertHasNoFormErrors();

        Mail::assertNotSent(TimesheetSubmittedNotification::class);
    }

    public function test_owner_can_edit_draft_but_not_after_submission(): void
    {
        $staff = $this->staff();

        $draft = Timesheet::factory()->create(['user_id' => $staff->id]);
        $submitted = Timesheet::factory()->submitted()->create(['user_id' => $staff->id]);

        $this->assertTrue($staff->can('update', $draft));
        $this->assertFalse($staff->can('update', $submitted));
    }

    public function test_manager_can_approve_a_direct_report_timesheet(): void
    {
        $manager = $this->staff(CanonicalRoles::MANAGEMENT);
        $report = User::factory()->create(['direct_manager_id' => $manager->id]);
        $report->assignRole(CanonicalRoles::TRAINER);

        $timesheet = Timesheet::factory()->submitted()->create(['user_id' => $report->id]);

        $this->actingAs($manager);

        Livewire::test(ViewTimesheet::class, ['record' => $timesheet->id])
            ->callAction('approve');

        $timesheet->refresh();
        $this->assertSame(TimesheetStatus::Approved, $timesheet->status);
        $this->assertSame($manager->id, $timesheet->reviewed_by);
        $this->assertNotNull($timesheet->reviewed_at);
    }

    public function test_manager_can_reject_with_a_comment(): void
    {
        $manager = $this->staff(CanonicalRoles::MANAGEMENT);
        $report = User::factory()->create(['direct_manager_id' => $manager->id]);
        $report->assignRole(CanonicalRoles::TRAINER);

        $timesheet = Timesheet::factory()->submitted()->create(['user_id' => $report->id]);

        $this->actingAs($manager);

        Livewire::test(ViewTimesheet::class, ['record' => $timesheet->id])
            ->callAction('reject', ['review_comment' => 'Please fix the hours on day 2.']);

        $timesheet->refresh();
        $this->assertSame(TimesheetStatus::Rejected, $timesheet->status);
        $this->assertSame('Please fix the hours on day 2.', $timesheet->review_comment);
    }

    public function test_unrelated_staff_cannot_review(): void
    {
        $owner = $this->staff();
        $other = $this->staff();
        $timesheet = Timesheet::factory()->submitted()->create(['user_id' => $owner->id]);

        $this->assertFalse($other->can('review', $timesheet));
    }

    public function test_query_scope_limits_visibility_by_role(): void
    {
        // NSO Admin is not a site admin, so it is scoped to its own + direct reports.
        $manager = $this->staff(CanonicalRoles::NSO_ADMIN);
        $report = User::factory()->create(['direct_manager_id' => $manager->id]);
        $report->assignRole(CanonicalRoles::TRAINER);
        $stranger = $this->staff();
        $siteAdmin = $this->staff(CanonicalRoles::SUPER_ADMIN);

        $managerSheet = Timesheet::factory()->create(['user_id' => $manager->id]);
        $reportSheet = Timesheet::factory()->create(['user_id' => $report->id]);
        $strangerSheet = Timesheet::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($manager);
        $visible = TimesheetResource::getEloquentQuery()->pluck('id');
        $this->assertTrue($visible->contains($managerSheet->id));
        $this->assertTrue($visible->contains($reportSheet->id));
        $this->assertFalse($visible->contains($strangerSheet->id));

        $this->actingAs($stranger);
        $visible = TimesheetResource::getEloquentQuery()->pluck('id');
        $this->assertTrue($visible->contains($strangerSheet->id));
        $this->assertFalse($visible->contains($reportSheet->id));

        $this->actingAs($siteAdmin);
        $this->assertTrue(TimesheetResource::getEloquentQuery()->pluck('id')->contains($strangerSheet->id));
    }

    public function test_csv_export_has_one_row_per_line_item(): void
    {
        $user = User::factory()->create(['name' => 'Jane Smith']);
        $timesheet = Timesheet::factory()->create(['user_id' => $user->id]);
        TimesheetEntry::factory()->count(2)->create(['timesheet_id' => $timesheet->id]);

        $csv = TimesheetCsv::generate(TimesheetCsv::load(Timesheet::query()->whereKey($timesheet->id)));

        // Header columns (fputcsv quotes multi-word fields, so check tokens).
        $this->assertStringContainsString('Costed To', $csv);
        $this->assertStringContainsString('Home Costing', $csv);
        $this->assertStringContainsString('Worked Hours', $csv);
        // One row per line item: the staff name appears once per entry.
        $this->assertSame(2, substr_count($csv, 'Jane'));
        $this->assertSame(2, substr_count($csv, 'Smith'));
    }

    public function test_csv_export_matches_payroll_format(): void
    {
        $user = User::factory()->create(['name' => 'Jane Smith']);
        $reviewer = User::factory()->create(['name' => 'Boss Person']);

        $timesheet = Timesheet::factory()->create([
            'user_id' => $user->id,
            'pay_group' => 'fortnightly',
            'employee_code' => 'EMP-123',
            'reviewed_by' => $reviewer->id,
            'review_comment' => 'Approved note',
        ]);

        TimesheetEntry::factory()->create([
            'timesheet_id' => $timesheet->id,
            'work_date' => '2026-04-06',
            'costed_to' => CostedTo::Training->value,
            'start_time' => '09:00',
            'end_time' => '09:30',
            'break_minutes' => 30,
            'comments' => 'My note',
        ]);

        $csv = TimesheetCsv::generate(TimesheetCsv::load(Timesheet::query()->whereKey($timesheet->id)));

        // New payroll headers.
        foreach (['PayGroup', 'Employee Code', 'StartTime', 'EndTime', 'Break Hours', 'Approver', 'Employee Comments', 'Approver Comments'] as $header) {
            $this->assertStringContainsString($header, $csv);
        }

        // Date + time format, break in hours, payroll + approver fields.
        $this->assertStringContainsString('06/04/2026 9:00:00 AM', $csv);
        $this->assertStringContainsString('06/04/2026 9:30:00 AM', $csv);
        $this->assertStringContainsString('Fortnightly', $csv);
        $this->assertStringContainsString('EMP-123', $csv);
        $this->assertStringContainsString('0.5', $csv);
        $this->assertStringContainsString('Boss Person', $csv);
        $this->assertStringContainsString('My note', $csv);
        $this->assertStringContainsString('Approved note', $csv);
    }

    public function test_site_admin_can_email_csv(): void
    {
        Mail::fake();

        $admin = $this->staff(CanonicalRoles::SUPER_ADMIN);
        $user = User::factory()->create(['name' => 'Jane Smith']);
        $timesheet = Timesheet::factory()->create(['user_id' => $user->id]);
        TimesheetEntry::factory()->create(['timesheet_id' => $timesheet->id]);

        $this->actingAs($admin);

        Livewire::test(ListTimesheets::class)
            ->callAction('emailCsv', ['recipient' => 'boss@example.com']);

        Mail::assertSent(TimesheetCsvReport::class);
    }

    public function test_courses_are_admin_only(): void
    {
        $employee = $this->staff();
        $this->actingAs($employee);
        $this->assertFalse(CourseResource::canViewAny());

        $admin = $this->staff(CanonicalRoles::SUPER_ADMIN);
        $this->actingAs($admin);
        $this->assertTrue(CourseResource::canViewAny());
    }

    public function test_timesheet_pages_render_for_staff(): void
    {
        $this->actingAs($this->staff());

        Livewire::test(ListTimesheets::class)->assertSuccessful();
        Livewire::test(CreateTimesheet::class)->assertSuccessful();
    }

    public function test_timesheets_tab_is_limited_to_managers(): void
    {
        $employee = $this->staff();
        $this->actingAs($employee);
        $this->assertFalse((new HomeDashboard)->canViewTimesheetsTab());

        $manager = $this->staff(CanonicalRoles::MANAGEMENT);
        $this->actingAs($manager);
        $this->assertTrue((new HomeDashboard)->canViewTimesheetsTab());

        // A plain employee who has a direct report counts as a manager too.
        $leadEmployee = $this->staff();
        User::factory()->create(['direct_manager_id' => $leadEmployee->id]);
        $this->actingAs($leadEmployee);
        $this->assertTrue((new HomeDashboard)->canViewTimesheetsTab());
    }

    public function test_dashboard_timesheets_tab_renders_with_submitted_timesheets(): void
    {
        $manager = $this->staff(CanonicalRoles::MANAGEMENT);
        $report = User::factory()->create(['direct_manager_id' => $manager->id]);
        $report->assignRole(CanonicalRoles::TRAINER);
        Timesheet::factory()->submitted()->create(['user_id' => $report->id]);

        $this->actingAs($manager);

        Livewire::test(HomeDashboard::class)
            ->call('setTab', 'timesheets')
            ->assertSuccessful();
    }

    public function test_dashboard_timesheets_tab_summarises_hours_and_recent_reviews(): void
    {
        $manager = $this->staff(CanonicalRoles::MANAGEMENT);
        $report = User::factory()->create(['direct_manager_id' => $manager->id]);
        $report->assignRole(CanonicalRoles::TRAINER);

        // Submitted timesheet with a 7.5h Training entry (this month).
        $submitted = Timesheet::factory()->submitted()->create(['user_id' => $report->id]);
        TimesheetEntry::factory()->for($submitted)->create([
            'costed_to' => CostedTo::Training,
            'work_date' => now(),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'break_minutes' => 30,
        ]);

        // Approved + reviewed timesheet with a 3h Admin entry (this month).
        $approved = Timesheet::factory()->approved()->create([
            'user_id' => $report->id,
            'reviewed_by' => $manager->id,
        ]);
        TimesheetEntry::factory()->for($approved)->create([
            'costed_to' => CostedTo::Admin,
            'work_date' => now(),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'break_minutes' => 0,
        ]);

        $this->actingAs($manager);

        $page = new HomeDashboard;

        $tiles = collect($page->getTimesheetTiles())->keyBy('label');
        $this->assertSame(1, $tiles['Pending approval']['value']);
        $this->assertSame('3.0', $tiles['Hours approved']['value']);

        $breakdown = collect($page->getTimesheetCostedToBreakdown())->keyBy('label');
        $this->assertEqualsWithDelta(7.5, $breakdown['Training']['hours'], 0.01);
        $this->assertEqualsWithDelta(3.0, $breakdown['Admin Time']['hours'], 0.01);

        $reviewed = $page->getRecentlyReviewedTimesheets();
        $this->assertCount(1, $reviewed);
        $this->assertEqualsWithDelta(3.0, (float) $reviewed->first()->entries_sum_worked_hours, 0.01);
    }
}
