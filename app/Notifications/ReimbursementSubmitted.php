<?php

namespace App\Notifications;

use App\Models\Reimbursement;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ReimbursementSubmitted extends Notification
{
    public function __construct(public Reimbursement $reimbursement) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $employee = $this->reimbursement->user?->name ?? 'Employee';
        $department = $this->reimbursement->department_snapshot ?? '—';
        $amount = number_format((float) $this->reimbursement->amount, 2);
        $date = $this->reimbursement->expense_date?->format('Y-m-d');

        return (new MailMessage)
            ->subject("Reimbursement submitted — {$employee} — NZD \${$amount}")
            ->greeting('Hi,')
            ->line("{$employee} ({$department}) submitted a reimbursement request.")
            ->line("Amount: NZD \${$amount}")
            ->line("Expense date: {$date}")
            ->line("Reason: {$this->reimbursement->reason}")
            ->action('Review reimbursement', URL::route('filament.admin.resources.reimbursements.edit', $this->reimbursement))
            ->line('Manager approval is required before this reimbursement is forwarded to Accounts.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reimbursement_id' => $this->reimbursement->getKey(),
            'amount' => $this->reimbursement->amount,
        ];
    }
}
