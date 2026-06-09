<?php

namespace Database\Factories;

use App\Enums\ContactSource;
use App\Enums\ContactType;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'type' => ContactType::Individual,
            'company' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+27 ## ### ####'),
            'source' => fake()->randomElement(ContactSource::cases()),
            'owner_id' => null,
            'notes' => fake()->boolean(40) ? fake()->paragraph() : null,
        ];
    }

    public function ownedBy(int $userId): static
    {
        return $this->state(fn () => ['owner_id' => $userId]);
    }

    public function company(): static
    {
        return $this->state(fn () => ['type' => ContactType::Company]);
    }
}
