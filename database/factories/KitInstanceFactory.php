<?php

namespace Database\Factories;

use App\Models\CustomerLocation;
use App\Models\KitInstance;
use App\Models\KitType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitInstance>
 */
class KitInstanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kit_type_id' => KitType::factory(),
            'customer_location_id' => CustomerLocation::factory(),
            'region_id' => null,
            'serial' => fake()->boolean(70) ? 'KIT-'.fake()->unique()->numberBetween(10000, 99999) : null,
            'notes' => null,
        ];
    }
}
