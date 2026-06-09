<?php

namespace Tests\Feature;

use App\Authorization\CanonicalRoles;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\EditTask;
use App\Filament\Widgets\MyTasksWidget;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskStatusChanged;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ShieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class, ShieldSeeder::class]);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole(CanonicalRoles::SUPER_ADMIN);

        $this->actingAs($this->superAdmin);
    }

    public function test_status_and_priority_cast_to_enums(): void
    {
        Notification::fake();

        $task = Task::factory()->done()->create();

        $this->assertInstanceOf(TaskStatus::class, $task->status);
        $this->assertInstanceOf(TaskPriority::class, $task->priority);
        $this->assertSame(TaskStatus::Done, $task->status);
    }

    public function test_creating_task_dispatches_assigned_notification_to_assignee(): void
    {
        Notification::fake();

        $assignee = User::factory()->create();

        Task::factory()->create([
            'assignee_id' => $assignee->id,
            'assigned_by_id' => $this->superAdmin->id,
        ]);

        Notification::assertSentTo($assignee, TaskAssigned::class);
    }

    public function test_status_change_dispatches_status_changed_notification(): void
    {
        Notification::fake();

        $assignee = User::factory()->create();
        $task = Task::factory()->create([
            'assignee_id' => $assignee->id,
            'assigned_by_id' => $this->superAdmin->id,
            'status' => TaskStatus::Open,
        ]);

        Notification::fake();
        $task->update(['status' => TaskStatus::InProgress]);

        Notification::assertSentTo($assignee, TaskStatusChanged::class);
        Notification::assertSentTo($this->superAdmin, TaskStatusChanged::class);
    }

    public function test_marking_done_sets_completed_at(): void
    {
        Notification::fake();

        $task = Task::factory()->create();

        $this->assertNull($task->completed_at);

        $task->update(['status' => TaskStatus::Done]);
        $task->refresh();

        $this->assertNotNull($task->completed_at);
    }

    public function test_overdue_scope_returns_open_tasks_with_past_due_dates(): void
    {
        Notification::fake();

        Task::factory()->overdue()->create();
        Task::factory()->done()->create(['due_date' => now()->subDays(5)]);
        Task::factory()->create(['due_date' => now()->addDays(2)]);

        $overdue = Task::query()->overdue()->get();

        $this->assertCount(1, $overdue);
    }

    public function test_can_create_task_via_resource(): void
    {
        Notification::fake();

        $assignee = User::factory()->create();

        Livewire::test(CreateTask::class)
            ->fillForm([
                'title' => 'Quarterly safety drill',
                'description' => 'Run drill at HQ',
                'priority' => TaskPriority::High->value,
                'status' => TaskStatus::Open->value,
                'assignee_id' => $assignee->id,
                'assigned_by_id' => $this->superAdmin->id,
                'due_date' => now()->addWeek()->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Task::class, [
            'title' => 'Quarterly safety drill',
            'priority' => 'high',
            'status' => 'open',
            'assignee_id' => $assignee->id,
        ]);
    }

    public function test_can_edit_task_status_via_resource(): void
    {
        Notification::fake();

        $task = Task::factory()->create([
            'assignee_id' => $this->superAdmin->id,
            'assigned_by_id' => $this->superAdmin->id,
            'status' => TaskStatus::Open,
        ]);

        Livewire::test(EditTask::class, ['record' => $task->id])
            ->fillForm(['status' => TaskStatus::InProgress->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $task->refresh();
        $this->assertSame(TaskStatus::InProgress, $task->status);
    }

    public function test_my_tasks_widget_only_shows_open_tasks_for_current_user(): void
    {
        Notification::fake();

        $other = User::factory()->create();

        $mineOpen = Task::factory()->create(['assignee_id' => $this->superAdmin->id, 'status' => TaskStatus::Open]);
        $mineDone = Task::factory()->done()->create(['assignee_id' => $this->superAdmin->id]);
        $someoneElse = Task::factory()->create(['assignee_id' => $other->id, 'status' => TaskStatus::Open]);

        Livewire::test(MyTasksWidget::class)
            ->assertCanSeeTableRecords([$mineOpen])
            ->assertCanNotSeeTableRecords([$mineDone, $someoneElse]);
    }
}
