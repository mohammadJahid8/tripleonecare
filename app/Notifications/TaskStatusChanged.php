<?php

namespace App\Notifications;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Task $task,
        public TaskStatus $previousStatus,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url('/admin/tasks/'.$this->task->getKey().'/edit');

        return (new MailMessage)
            ->subject("Task status changed: {$this->task->title}")
            ->line("The task '{$this->task->title}' has changed status.")
            ->line('From: '.$this->previousStatus->getLabel())
            ->line('To: '.$this->task->status->getLabel())
            ->action('View task', $url);
    }
}
