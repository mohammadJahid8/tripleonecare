<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url('/admin/tasks/'.$this->task->getKey().'/edit');

        return (new MailMessage)
            ->subject("Task assigned: {$this->task->title}")
            ->line("You have been assigned a new task: {$this->task->title}.")
            ->when(
                $this->task->due_date,
                fn (MailMessage $mail) => $mail->line('Due: '.$this->task->due_date->toFormattedDateString()),
            )
            ->line('Priority: '.$this->task->priority->getLabel())
            ->action('View task', $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->getKey(),
            'title' => $this->task->title,
            'priority' => $this->task->priority->value,
            'due_date' => $this->task->due_date?->toDateString(),
            'assigned_by_id' => $this->task->assigned_by_id,
        ];
    }
}
