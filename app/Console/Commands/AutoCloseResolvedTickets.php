<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:auto-close {--days=7}')]
#[Description('Auto-close tickets that have been Resolved for more than N days (default 7).')]
class AutoCloseResolvedTickets extends Command
{
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);

        $tickets = Ticket::query()
            ->where('status', TicketStatus::Resolved->value)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', $cutoff)
            ->get();

        $count = 0;
        foreach ($tickets as $ticket) {
            $ticket->update(['status' => TicketStatus::Closed]);
            $count++;
        }

        $this->info("Auto-closed {$count} ticket(s) resolved >= {$days} day(s) ago.");

        return self::SUCCESS;
    }
}
