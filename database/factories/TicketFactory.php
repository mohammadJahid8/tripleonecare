<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => fake()->sentence(6),
            'body' => fake()->paragraph(3),
            'category_id' => TicketCategory::factory(),
            'status' => TicketStatus::Open,
            'priority' => fake()->randomElement(TicketPriority::cases()),
            'requester_id' => User::factory(),
            'assignee_id' => null,
            'due_at' => null,
            'resolved_at' => null,
            'closed_at' => null,
        ];
    }

    public function requestedBy(int $userId): static
    {
        return $this->state(fn () => ['requester_id' => $userId]);
    }

    public function assignedTo(int $userId): static
    {
        return $this->state(fn () => ['assignee_id' => $userId]);
    }

    public function withStatus(TicketStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Open,
            'due_at' => now()->subDays(2),
        ]);
    }
}
