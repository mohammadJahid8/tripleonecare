<?php

namespace App\Notifications;

use App\Models\Reimbursement;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

class ReimbursementBatchSubmitted extends Notification
{
    /**
     * @param  Collection<int, Reimbursement>  $reimbursements
     */
    public function __construct(public Collection $reimbursements) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $first = $this->reimbursements->first();
        $employee = $first?->user?->name ?? 'Employee';
        $department = $first?->department_snapshot ?? '—';
        $count = $this->reimbursements->count();
        $totalAmount = (float) $this->reimbursements->sum('amount');
        $totalFormatted = number_format($totalAmount, 2);

        $subject = $count === 1
            ? "Reimbursement submitted — {$employee} — NZD \${$totalFormatted}"
            : "Reimbursement batch submitted — {$employee} — {$count} items, NZD \${$totalFormatted}";

        $message = (new MailMessage)
            ->subject($subject)
            ->greeting('Hi,')
            ->line("{$employee} ({$department}) submitted {$count} reimbursement"
                .($count === 1 ? '' : 's')
                .' totalling NZD $'.$totalFormatted.'.');

        foreach ($this->reimbursements as $r) {
            $amount = number_format((float) $r->amount, 2);
            $date = $r->expense_date?->format('Y-m-d') ?? '—';
            $message->line("• {$date} — NZD \${$amount} — {$r->reason}");
        }

        if ($first !== null) {
            $message->action(
                'Review reimbursements',
                URL::route('filament.admin.resources.reimbursements.edit', $first),
            );
        }

        return $message->line('Manager approval is required before these are forwarded to Accounts.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'count' => $this->reimbursements->count(),
            'total_amount' => (float) $this->reimbursements->sum('amount'),
            'ids' => $this->reimbursements->pluck('id')->all(),
        ];
    }
}
