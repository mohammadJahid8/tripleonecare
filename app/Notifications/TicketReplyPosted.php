<?php

namespace App\Notifications;

use App\Models\TicketReply;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TicketReplyPosted extends Notification
{
    public function __construct(public TicketReply $reply) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->reply->ticket;
        $url = url('/admin/tickets/'.$ticket->getKey());
        $authorName = $this->reply->user?->name ?? 'Someone';
        $kind = $this->reply->is_internal ? 'Internal note' : 'Reply';

        return (new MailMessage)
            ->subject("[{$kind}] Ticket #{$ticket->id}: {$ticket->subject}")
            ->greeting('Hi '.($notifiable->name ?? 'there').',')
            ->line("{$authorName} added a {$kind} on ticket #{$ticket->id}: {$ticket->subject}")
            ->line(Str::limit(strip_tags($this->reply->body), 400))
            ->action('Open ticket', $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->reply->ticket_id,
            'reply_id' => $this->reply->getKey(),
            'author' => $this->reply->user?->name,
            'is_internal' => $this->reply->is_internal,
        ];
    }
}
