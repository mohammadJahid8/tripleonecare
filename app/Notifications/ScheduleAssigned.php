<?php

namespace App\Notifications;

use App\Models\Schedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ScheduleAssigned extends Notification implements ShouldQueue
{
    use Queueable;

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
            ->subject("Schedule assigned: {$this->schedule->title}")
            ->line("You have been assigned to '{$this->schedule->title}'.")
            ->line('Region: '.($this->schedule->region?->name ?? '—'))
            ->line('Starts: '.$this->schedule->starts_at->toDayDateTimeString())
            ->line('Ends: '.$this->schedule->ends_at->toDayDateTimeString())
            ->when(
                $this->schedule->location,
                fn (MailMessage $m) => $m->line('Location: '.$this->schedule->location),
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
            'region' => $this->schedule->region?->name,
            'starts_at' => $this->schedule->starts_at?->toDateTimeString(),
            'ends_at' => $this->schedule->ends_at?->toDateTimeString(),
        ];
    }
}
