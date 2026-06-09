<?php

namespace Database\Factories;

use App\Models\KitType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KitType>
 */
class KitTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Workplace Standard Kit',
            'Vehicle Kit',
            'Eyewash Station',
            'Burns Kit',
            'Snake Bite Kit',
            'Marine Kit',
        ]).' '.fake()->unique()->numberBetween(1000, 9999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'code' => 'FAK-'.fake()->unique()->numberBetween(1000, 9999),
            'mode' => 'boolean',
            'items' => [
                ['name' => 'Bandages', 'qty' => 5],
                ['name' => 'Antiseptic Wipes', 'qty' => 10],
                ['name' => 'Gauze Pads', 'qty' => 8],
            ],
            'is_active' => true,
        ];
    }
}
