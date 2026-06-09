<?php

namespace Database\Factories;

use App\Enums\DealStatus;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deal>
 */
class DealFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->catchPhrase(),
            'contact_id' => Contact::factory(),
            'pipeline_id' => Pipeline::factory(),
            'stage_id' => function (array $attributes): int {
                return PipelineStage::factory()->create([
                    'pipeline_id' => $attributes['pipeline_id'],
                ])->id;
            },
            'value' => fake()->randomFloat(2, 1000, 250000),
            'expected_close_at' => fake()->boolean(70) ? fake()->dateTimeBetween('-7 days', '+60 days') : null,
            'owner_id' => null,
            'status' => DealStatus::Open,
            'notes' => fake()->boolean(30) ? fake()->paragraph() : null,
        ];
    }

    public function ownedBy(int $userId): static
    {
        return $this->state(fn () => ['owner_id' => $userId]);
    }

    public function withStatus(DealStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
