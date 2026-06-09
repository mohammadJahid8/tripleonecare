<?php

namespace App\Observers;

use App\Enums\TicketStatus;
use App\Models\TicketReply;
use App\Models\User;
use App\Notifications\TicketReplyPosted;

class TicketReplyObserver
{
    public function created(TicketReply $reply): void
    {
        $ticket = $reply->ticket;

        if ($ticket === null) {
            return;
        }

        if (! $reply->is_internal) {
            $authorIsAssignee = $reply->user_id === $ticket->assignee_id;
            $authorIsRequester = $reply->user_id === $ticket->requester_id;

            $newStatus = match (true) {
                $authorIsAssignee && $ticket->status === TicketStatus::Open => TicketStatus::InProgress,
                $authorIsRequester && $ticket->status === TicketStatus::AwaitingRequester => TicketStatus::InProgress,
                default => null,
            };

            if ($newStatus !== null) {
                $ticket->update(['status' => $newStatus]);
            }
        }

        $recipientIds = $reply->is_internal
            ? array_filter([$ticket->assignee_id])
            : array_filter([$ticket->requester_id, $ticket->assignee_id]);

        $recipientIds = array_values(array_diff($recipientIds, array_filter([$reply->user_id])));

        if (empty($recipientIds)) {
            return;
        }

        User::query()
            ->whereIn('id', $recipientIds)
            ->get()
            ->each(fn (User $user) => $user->notify(new TicketReplyPosted($reply)));
    }
}
