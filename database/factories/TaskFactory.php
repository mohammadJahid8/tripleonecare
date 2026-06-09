<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'assignee_id' => User::factory(),
            'assigned_by_id' => User::factory(),
            'due_date' => fake()->dateTimeBetween('-1 week', '+2 weeks')->format('Y-m-d'),
            'priority' => fake()->randomElement(TaskPriority::cases()),
            'status' => TaskStatus::Open,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => ['status' => TaskStatus::InProgress]);
    }

    public function done(): static
    {
        return $this->state(fn () => [
            'status' => TaskStatus::Done,
            'completed_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'due_date' => now()->subDays(3)->toDateString(),
            'status' => TaskStatus::Open,
        ]);
    }
}
