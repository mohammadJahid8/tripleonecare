<?php

namespace Database\Factories;

use App\Enums\CrmActivityType;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmActivity>
 */
class CrmActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(CrmActivityType::cases()),
            'subject_type' => Contact::class,
            'subject_id' => Contact::factory(),
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'occurred_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ];
    }

    public function forContact(Contact $contact): static
    {
        return $this->state(fn () => [
            'subject_type' => Contact::class,
            'subject_id' => $contact->id,
        ]);
    }

    public function forDeal(Deal $deal): static
    {
        return $this->state(fn () => [
            'subject_type' => Deal::class,
            'subject_id' => $deal->id,
        ]);
    }

    public function ofType(CrmActivityType $type): static
    {
        return $this->state(fn () => ['type' => $type]);
    }
}
