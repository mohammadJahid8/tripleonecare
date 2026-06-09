<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketStatusChanged extends Notification
{
    public function __construct(public Ticket $ticket, public TicketStatus $newStatus) {}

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
            ->subject("Ticket #{$this->ticket->id} {$this->newStatus->getLabel()}")
            ->greeting('Hi '.($notifiable->name ?? 'there').',')
            ->line("Ticket #{$this->ticket->id} \"{$this->ticket->subject}\" was marked {$this->newStatus->getLabel()}.")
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
            'status' => $this->newStatus->value,
        ];
    }
}
