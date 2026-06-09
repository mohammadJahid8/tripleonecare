<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentAssignment>
 */
class EquipmentAssignmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'user_id' => User::factory(),
            'checked_out_at' => now(),
            'returned_at' => null,
            'condition_on_checkout' => 'good',
            'condition_on_return' => null,
            'photos_checkout' => null,
            'photos_return' => null,
            'notes' => null,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn () => [
            'returned_at' => now(),
            'condition_on_return' => 'good',
        ]);
    }
}
