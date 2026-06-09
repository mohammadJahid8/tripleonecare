<?php

namespace Database\Seeders;

use App\Models\Pipeline;
use Illuminate\Database\Seeder;

class DefaultPipelineSeeder extends Seeder
{
    public function run(): void
    {
        $pipeline = Pipeline::query()->updateOrCreate(
            ['slug' => 'sales'],
            [
                'name' => 'Sales Pipeline',
                'is_default' => true,
                'sort' => 0,
            ],
        );

        $stages = [
            ['name' => 'New', 'color' => '#6B7280', 'is_won' => false, 'is_lost' => false],
            ['name' => 'Contacted', 'color' => '#0EA5E9', 'is_won' => false, 'is_lost' => false],
            ['name' => 'Qualified', 'color' => '#2A2769', 'is_won' => false, 'is_lost' => false],
            ['name' => 'Proposal Sent', 'color' => '#F59E0B', 'is_won' => false, 'is_lost' => false],
            ['name' => 'Negotiating', 'color' => '#F9C81D', 'is_won' => false, 'is_lost' => false],
            ['name' => 'Won', 'color' => '#10B981', 'is_won' => true, 'is_lost' => false],
            ['name' => 'Lost', 'color' => '#EF4444', 'is_won' => false, 'is_lost' => true],
        ];

        foreach ($stages as $sort => $stage) {
            $pipeline->stages()->updateOrCreate(
                ['name' => $stage['name']],
                array_merge($stage, ['sort' => $sort]),
            );
        }
    }
}
