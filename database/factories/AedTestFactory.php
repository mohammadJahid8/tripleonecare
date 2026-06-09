<?php

namespace Database\Factories;

use App\Enums\AedTestResult;
use App\Models\AedTest;
use App\Models\Contact;
use App\Models\CustomerLocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AedTest>
 */
class AedTestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contact_id' => Contact::factory(),
            'customer_location_id' => CustomerLocation::factory(),
            'tested_by' => User::factory(),
            'tested_at' => now()->toDateString(),
            'aed_serial' => 'AED-'.fake()->unique()->numberBetween(100000, 999999),
            'result' => AedTestResult::Pass,
            'items' => AedTest::defaultItems(),
            'photos' => null,
            'notes' => null,
            'next_test_due' => now()->addYear()->toDateString(),
        ];
    }
}
