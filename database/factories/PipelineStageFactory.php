<?php

namespace Database\Factories;

use App\Models\Pipeline;
use App\Models\PipelineStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PipelineStage>
 */
class PipelineStageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pipeline_id' => Pipeline::factory(),
            'name' => fake()->word(),
            'sort' => 0,
            'is_won' => false,
            'is_lost' => false,
            'color' => '#6B7280',
        ];
    }

    public function won(): static
    {
        return $this->state(fn () => ['is_won' => true, 'name' => 'Won', 'color' => '#10B981']);
    }

    public function lost(): static
    {
        return $this->state(fn () => ['is_lost' => true, 'name' => 'Lost', 'color' => '#EF4444']);
    }
}
