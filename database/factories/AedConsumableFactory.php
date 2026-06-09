<?php

namespace Database\Factories;

use App\Models\AedConsumable;
use App\Models\AedDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AedConsumable>
 */
class AedConsumableFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aed_device_id' => AedDevice::factory(),
            'kind' => 'battery',
            'serial' => fake()->boolean(70) ? strtoupper(fake()->bothify('CONS-####??')) : null,
            'purchase_date' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'tidy_sale_number' => null,
            'expiry_date' => fake()->dateTimeBetween('+6 months', '+4 years')->format('Y-m-d'),
            'replaced_at' => null,
        ];
    }
}
