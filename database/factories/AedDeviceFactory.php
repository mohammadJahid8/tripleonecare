<?php

namespace Database\Factories;

use App\Models\AedDevice;
use App\Models\CustomerLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AedDevice>
 */
class AedDeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_location_id' => CustomerLocation::factory(),
            'manufacturer' => fake()->randomElement(['HeartSine', 'Philips', 'ZOLL', 'Defibtech', 'Cardiac Science']),
            'model' => fake()->bothify('AED-??##'),
            'serial' => 'AED-'.fake()->unique()->numberBetween(100000, 999999),
            'manufactured_year' => fake()->numberBetween(2018, (int) date('Y')),
            'tidy_sale_number' => fake()->boolean(60) ? 'TIDY-'.fake()->unique()->numberBetween(10000, 99999) : null,
            'purchase_date' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'notes' => null,
            'region_id' => null,
        ];
    }
}
