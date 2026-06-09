<?php

namespace Database\Seeders;

use App\Models\AllowanceType;
use Illuminate\Database\Seeder;

class AllowanceTypesSeeder extends Seeder
{
    /**
     * Source: Triple One Care — Travel & Meal Policy V8.0 (031225V8.0(CAW)).
     * Maximum daily allowance is $45.00.
     */
    public function run(): void
    {
        $types = [
            ['name' => 'First Day — Depart before 6:00am', 'slug' => 'first-day-before-6am', 'calculation' => 'meal', 'default_amount' => 35.00],
            ['name' => 'First Day — Depart after 6:00am', 'slug' => 'first-day-after-6am', 'calculation' => 'meal', 'default_amount' => 25.00],
            ['name' => 'First Day — Depart after 6:00pm', 'slug' => 'first-day-after-6pm', 'calculation' => 'meal', 'default_amount' => 0.00],
            ['name' => 'Full days away', 'slug' => 'full-days-away', 'calculation' => 'meal', 'default_amount' => 45.00],
            ['name' => 'Last Day — Arrive home before 2:00pm', 'slug' => 'last-day-before-2pm', 'calculation' => 'meal', 'default_amount' => 15.00],
            ['name' => 'Last Day — Arrive home before 8:00pm', 'slug' => 'last-day-before-8pm', 'calculation' => 'meal', 'default_amount' => 25.00],
            ['name' => 'Last Day — Arrive home after 8:00pm', 'slug' => 'last-day-after-8pm', 'calculation' => 'meal', 'default_amount' => 45.00],
            ['name' => 'International Travel Allowance', 'slug' => 'international-travel', 'calculation' => 'manual', 'default_amount' => null],
            ['name' => 'International Incidental Allowance', 'slug' => 'international-incidental', 'calculation' => 'manual', 'default_amount' => null],
            ['name' => 'No Selection', 'slug' => 'no-selection', 'calculation' => 'fixed', 'default_amount' => 0.00],
        ];

        foreach ($types as $ordering => $type) {
            AllowanceType::query()->updateOrCreate(
                ['slug' => $type['slug']],
                array_merge($type, [
                    'uses_mileage' => false,
                    'is_active' => true,
                ]),
            );
        }
    }
}
