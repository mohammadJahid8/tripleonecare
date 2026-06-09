<?php

namespace App\Notifications;

use App\Models\Schedule;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SchedulePublished extends Notification
{
    public function __construct(public Schedule $schedule) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url('/admin/schedules/'.$this->schedule->getKey().'/edit');

        return (new MailMessage)
            ->subject("Schedule published — {$this->schedule->title}")
            ->line("The schedule '{$this->schedule->title}' has been published.")
            ->line('Starts: '.$this->schedule->starts_at->toDayDateTimeString())
            ->line('Ends: '.$this->schedule->ends_at->toDayDateTimeString())
            ->when(
                $this->schedule->location,
                fn (MailMessage $m) => $m->line('Location: '.$this->schedule->location),
            )
            ->when(
                $this->schedule->instructor?->name,
                fn (MailMessage $m) => $m->line('Instructor: '.$this->schedule->instructor->name),
            )
            ->when(
                $this->schedule->notes,
                fn (MailMessage $m) => $m->line('Notes: '.$this->schedule->notes),
            )
            ->action('View schedule', $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'schedule_id' => $this->schedule->getKey(),
            'title' => $this->schedule->title,
            'starts_at' => $this->schedule->starts_at?->toDateTimeString(),
            'message' => "Schedule published: {$this->schedule->title}",
        ];
    }
}
