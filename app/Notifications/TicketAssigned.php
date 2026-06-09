<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssigned extends Notification
{
    public function __construct(public Ticket $ticket) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url('/admin/tickets/'.$this->ticket->getKey());

        return (new MailMessage)
            ->subject("Ticket assigned: {$this->ticket->subject}")
            ->greeting('Hi '.($notifiable->name ?? 'there').',')
            ->line("You have been assigned ticket #{$this->ticket->id}: {$this->ticket->subject}")
            ->line('Priority: '.$this->ticket->priority->getLabel())
            ->line('Category: '.($this->ticket->category?->name ?? '—'))
            ->when(
                $this->ticket->due_at,
                fn (MailMessage $m) => $m->line('Due: '.$this->ticket->due_at->toDayDateTimeString()),
            )
            ->action('View ticket', $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->getKey(),
            'subject' => $this->ticket->subject,
            'priority' => $this->ticket->priority->value,
            'category' => $this->ticket->category?->name,
        ];
    }
}
