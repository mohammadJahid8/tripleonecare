<?php

namespace Database\Factories;

use App\Models\TicketCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TicketCategory>
 */
class TicketCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name),
            'color' => '#6B7280',
            'default_assignee_id' => null,
            'default_due_hours' => null,
            'sort' => 0,
        ];
    }

    public function withDefaultAssignee(int $userId): static
    {
        return $this->state(fn () => ['default_assignee_id' => $userId]);
    }

    public function withSla(int $hours): static
    {
        return $this->state(fn () => ['default_due_hours' => $hours]);
    }
}
