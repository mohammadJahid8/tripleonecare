<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * The company course catalogue supplied by the client. Each row is the
     * course name and its standard length in hours. Exact-name duplicates are
     * collapsed by firstOrCreate.
     *
     * @var list<array{0: string, 1: float}>
     */
    private const COURSES = [
        ['Provide Basic Life Support', 4],
        ['Foundation First Aid', 8],
        ['Foundation First Aid (Hybrid)', 4],
        ['FFA Refresher & NZFA Ref or TOOL Refresher', 6],
        ['New Zealand First Aid', 12],
        ['New Zealand First Aid (Hybrid)', 8],
        ['Manage First Aid in a Emergency - 6400 only', 4],
        ['Outdoor First Aid', 8],
        ['New Zealand Outdoor First Aid', 8],
        ['Advanced Outdoor First Aid - 2 days - Full', 16],
        ['New Zealand Outdoor First Aid Refresher / Advanced Outdoor First Aid Refresher', 8],
        ['Outdoor Emergency Care Management - 424', 8],
        ['Provide Basic Emergency Care - Full', 24],
        ['Provide Basic Emergency Care - Refresher', 8],
        ['NZRC CORE Immediate - Adult', 4],
        ['NZRC CORE Immediate Adult & Child Collapse (incl. adult/child/infant collapse)', 6],
        ['NZRC CORE Advanced incl. NZRC assessment', 8],
        ['ALS - Immediate', 4],
        ['ALS - Advanced', 8],
        ['Vaccinator', 2.5],
        ['Coastal Medic', 8],
        ['Offshore Medic', 8],
        ['Combined Coastal and Offshore Medic', 16],
        ['STCW - 5 day', 40],
        ['STCW - 4 day', 32],
        ['STCW 1 day', 16],
        ['NZRC Immediate', 6],
        ['NZRC Advanced', 8],
    ];

    public function run(): void
    {
        foreach (self::COURSES as [$name, $hours]) {
            Course::firstOrCreate(
                ['name' => $name],
                ['standard_hours' => $hours, 'is_active' => true],
            );
        }
    }
}
