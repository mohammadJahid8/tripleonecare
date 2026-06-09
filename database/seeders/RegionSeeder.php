<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            ['name' => 'Northland', 'color' => '#2A2769'],
            ['name' => 'Auckland', 'color' => '#F9C81D'],
            ['name' => 'Waikato', 'color' => '#1E3A8A'],
            ['name' => 'Bay of Plenty', 'color' => '#0F766E'],
            ['name' => 'Gisborne', 'color' => '#B45309'],
            ['name' => "Hawke's Bay", 'color' => '#65A30D'],
            ['name' => 'Taranaki', 'color' => '#9333EA'],
            ['name' => 'Manawatū-Whanganui', 'color' => '#DB2777'],
            ['name' => 'Wellington', 'color' => '#0EA5E9'],
            ['name' => 'Tasman', 'color' => '#14B8A6'],
            ['name' => 'Nelson', 'color' => '#F97316'],
            ['name' => 'Marlborough', 'color' => '#7C3AED'],
            ['name' => 'West Coast', 'color' => '#0891B2'],
            ['name' => 'Canterbury', 'color' => '#DC2626'],
            ['name' => 'Otago', 'color' => '#059669'],
            ['name' => 'Southland', 'color' => '#4F46E5'],
        ];

        foreach ($regions as $region) {
            Region::firstOrCreate(['name' => $region['name']], $region);
        }
    }
}
