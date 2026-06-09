<?php

namespace Database\Seeders;

use App\Models\TicketCategory;
use Illuminate\Database\Seeder;

class DefaultTicketCategoriesSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'it', 'name' => 'IT', 'color' => '#0EA5E9', 'default_due_hours' => 24],
            ['slug' => 'hr', 'name' => 'HR', 'color' => '#F9C81D', 'default_due_hours' => 48],
            ['slug' => 'equipment', 'name' => 'Equipment', 'color' => '#10B981', 'default_due_hours' => 72],
            ['slug' => 'operations', 'name' => 'Operations', 'color' => '#2A2769', 'default_due_hours' => 48],
            ['slug' => 'other', 'name' => 'Other', 'color' => '#6B7280', 'default_due_hours' => null],
        ];

        foreach ($categories as $sort => $category) {
            TicketCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                array_merge($category, ['sort' => $sort]),
            );
        }
    }
}
