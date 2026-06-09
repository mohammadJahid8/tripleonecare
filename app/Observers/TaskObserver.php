<?php

namespace App\Observers;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskStatusChanged;
use Illuminate\Support\Facades\Notification;

class TaskObserver
{
    public function created(Task $task): void
    {
        if ($task->assignee) {
            $task->assignee->notify(new TaskAssigned($task));
        }
    }

    public function updated(Task $task): void
    {
        if ($task->wasChanged('assignee_id') && $task->assignee) {
            $task->assignee->notify(new TaskAssigned($task));
        }

        if ($task->wasChanged('status')) {
            $previous = TaskStatus::from($task->getRawOriginal('status'));
            $recipients = collect([$task->assignee, $task->assignedBy])->filter();

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new TaskStatusChanged($task, $previous));
            }

            if ($task->status === TaskStatus::Done && $task->completed_at === null) {
                $task->completed_at = now();
                $task->saveQuietly();
            }
        }
    }
}
