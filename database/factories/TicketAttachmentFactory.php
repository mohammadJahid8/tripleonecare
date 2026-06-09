<?php

namespace Database\Factories;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketAttachment>
 */
class TicketAttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attachable_type' => Ticket::class,
            'attachable_id' => Ticket::factory(),
            'uploaded_by_id' => User::factory(),
            'filename' => fake()->word().'.pdf',
            'path' => 'tickets/'.fake()->uuid().'.pdf',
            'size' => fake()->numberBetween(1000, 5_000_000),
            'mime' => 'application/pdf',
        ];
    }

    public function forTicket(Ticket $ticket): static
    {
        return $this->state(fn () => [
            'attachable_type' => Ticket::class,
            'attachable_id' => $ticket->id,
        ]);
    }

    public function forReply(TicketReply $reply): static
    {
        return $this->state(fn () => [
            'attachable_type' => TicketReply::class,
            'attachable_id' => $reply->id,
        ]);
    }
}
