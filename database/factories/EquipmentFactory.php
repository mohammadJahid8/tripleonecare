<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'serial_number' => strtoupper(fake()->unique()->bothify('???-#####')),
            'type' => fake()->randomElement(['AED', 'First Aid Kit', 'Defibrillator', 'Trauma Bag', 'Oxygen Tank']),
            'status' => EquipmentStatus::Available,
            'location' => fake()->city(),
            'notes' => null,
        ];
    }

    public function assigned(): static
    {
        return $this->state(fn () => [
            'status' => EquipmentStatus::Assigned,
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn () => [
            'status' => EquipmentStatus::Retired,
        ]);
    }
}
