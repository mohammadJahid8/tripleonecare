<?php

namespace Database\Seeders;

use App\Models\Qualification;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class QualificationSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $names = ['Doctor', 'Nurse', 'EMT/Paramedic', 'Military Medic', 'Other', 'None'];

        foreach ($names as $name) {
            Qualification::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true],
            );
        }
    }
}
