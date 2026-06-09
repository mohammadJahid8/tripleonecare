<?php

namespace Database\Factories;

use App\Models\Region;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-1 week', '+2 weeks');
        $end = (clone $start)->modify('+'.fake()->numberBetween(1, 4).' hours');

        return [
            'title' => fake()->randomElement(['First Aid Course', 'CPR Refresher', 'Fire Safety Training', 'AED Workshop']),
            'instructor_id' => User::factory(),
            'region_id' => Region::factory(),
            'starts_at' => $start,
            'ends_at' => $end,
            'location' => fake()->city(),
            'notes' => null,
            'cross_region_override' => false,
        ];
    }
}
