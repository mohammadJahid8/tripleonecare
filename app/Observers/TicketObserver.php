<?php

namespace App\Observers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketStatusChanged;

class TicketObserver
{
    public function creating(Ticket $ticket): void
    {
        $category = $ticket->category_id ? TicketCategory::query()->find($ticket->category_id) : null;

        if ($category === null) {
            return;
        }

        if ($ticket->assignee_id === null && $category->default_assignee_id !== null) {
            $ticket->assignee_id = $category->default_assignee_id;
        }

        if ($ticket->due_at === null && $category->default_due_hours !== null) {
            $ticket->due_at = now()->addHours($category->default_due_hours);
        }
    }

    public function saving(Ticket $ticket): void
    {
        $newStatus = $this->resolveStatus($ticket->status);
        $previousStatus = $this->resolveStatus($ticket->getOriginal('status'));

        if ($newStatus === null || $previousStatus === $newStatus) {
            return;
        }

        if ($newStatus === TicketStatus::Resolved && $ticket->resolved_at === null) {
            $ticket->resolved_at = now();
        }

        if ($newStatus === TicketStatus::Closed && $ticket->closed_at === null) {
            $ticket->closed_at = now();
        }
    }

    public function created(Ticket $ticket): void
    {
        if ($ticket->assignee_id !== null) {
            $assignee = User::query()->find($ticket->assignee_id);
            $assignee?->notify(new TicketAssigned($ticket));
        }
    }

    public function updated(Ticket $ticket): void
    {
        if ($ticket->wasChanged('assignee_id') && $ticket->assignee_id !== null) {
            $assignee = User::query()->find($ticket->assignee_id);
            $assignee?->notify(new TicketAssigned($ticket));
        }

        if ($ticket->wasChanged('status')) {
            $newStatus = $this->resolveStatus($ticket->status);

            if ($newStatus === TicketStatus::Resolved || $newStatus === TicketStatus::Closed) {
                $requester = $ticket->requester;
                $requester?->notify(new TicketStatusChanged($ticket, $newStatus));
            }
        }
    }

    private function resolveStatus(mixed $value): ?TicketStatus
    {
        if ($value instanceof TicketStatus) {
            return $value;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return TicketStatus::tryFrom($value);
    }
}
