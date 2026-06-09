<?php

namespace Database\Factories;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration' => Str::upper(Str::random(3)).Str::random(3),
            'make' => $this->faker->randomElement(['Toyota', 'Ford', 'Mitsubishi', 'Mazda', 'Nissan']),
            'model' => $this->faker->randomElement(['Hilux', 'Ranger', 'Triton', 'BT-50', 'Navara']),
            'year' => $this->faker->numberBetween(2018, 2026),
            'vin' => Str::upper(Str::random(17)),
            'status' => VehicleStatus::Active,
            'notes' => null,
        ];
    }
}
