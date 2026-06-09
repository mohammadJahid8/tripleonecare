<?php

namespace App\Notifications;

use App\Models\Schedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ScheduleChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    public function __construct(
        public Schedule $schedule,
        public array $changes,
    ) {}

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

        $message = (new MailMessage)
            ->subject("Schedule updated: {$this->schedule->title}")
            ->line("Your schedule '{$this->schedule->title}' has been updated.");

        foreach ($this->changes as $field => $diff) {
            $message->line(ucfirst(str_replace('_', ' ', $field)).': '.$this->stringify($diff['old']).' → '.$this->stringify($diff['new']));
        }

        return $message->action('View schedule', $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'schedule_id' => $this->schedule->getKey(),
            'title' => $this->schedule->title,
            'changes' => array_keys($this->changes),
        ];
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i');
        }

        return (string) $value;
    }
}
