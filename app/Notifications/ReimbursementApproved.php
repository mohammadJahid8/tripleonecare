<?php

namespace App\Notifications;

use App\Models\Reimbursement;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ReimbursementApproved extends Notification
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
        $approver = $this->reimbursement->approver?->name ?? 'Manager';

        return (new MailMessage)
            ->subject("Reimbursement approved — {$employee} — NZD \${$amount}")
            ->greeting('Hi Accounts,')
            ->line("A reimbursement has been approved by {$approver} and is ready for payroll.")
            ->line("Employee: {$employee}")
            ->line("Department: {$department}")
            ->line("Amount: NZD \${$amount}")
            ->line("Expense date: {$this->reimbursement->expense_date?->format('Y-m-d')}")
            ->action('View in portal', URL::route('filament.admin.resources.reimbursements.edit', $this->reimbursement));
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
