<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\CustomerLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerLocation>
 */
class CustomerLocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'name' => fake()->company().' Site',
            'address_line' => fake()->streetAddress(),
            'city' => fake()->city(),
            'postcode' => fake()->postcode(),
            'region_id' => null,
            'contact_person' => fake()->name(),
            'contact_phone' => fake()->numerify('+64 ## ### ####'),
            'contact_email' => fake()->safeEmail(),
            'notes' => null,
        ];
    }

    public function standalone(): static
    {
        return $this->state(fn () => ['contact_id' => null]);
    }
}
