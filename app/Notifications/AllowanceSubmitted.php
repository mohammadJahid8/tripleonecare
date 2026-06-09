<?php

namespace App\Notifications;

use App\Models\Allowance;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class AllowanceSubmitted extends Notification
{
    public function __construct(public Allowance $allowance) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $employee = $this->allowance->user?->name ?? 'Employee';
        $period = $this->allowance->period_start?->format('Y-m-d').' → '.$this->allowance->period_end?->format('Y-m-d');
        $total = number_format((float) $this->allowance->total, 2);

        return (new MailMessage)
            ->subject("Allowance submitted — {$employee} ({$period})")
            ->greeting('Hi,')
            ->line("{$employee} has submitted an allowance for the period {$period}.")
            ->line("Total: NZD \${$total}")
            ->action('View allowance', URL::route('filament.admin.resources.allowances.edit', $this->allowance))
            ->line('Per the Travel & Meal Policy V8.0, this submission requires manager approval prior to payroll.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'allowance_id' => $this->allowance->getKey(),
            'period' => $this->allowance->period_start?->toDateString().' to '.$this->allowance->period_end?->toDateString(),
            'total' => $this->allowance->total,
        ];
    }
}
