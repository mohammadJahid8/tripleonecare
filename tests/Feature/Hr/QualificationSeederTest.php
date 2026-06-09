<?php

namespace Tests\Feature\Hr;

use App\Models\Qualification;
use Database\Seeders\QualificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QualificationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_six_canonical_qualifications(): void
    {
        $this->seed(QualificationSeeder::class);

        $this->assertSame(6, Qualification::count());

        foreach (['Doctor', 'Nurse', 'EMT/Paramedic', 'Military Medic', 'Other', 'None'] as $name) {
            $this->assertDatabaseHas('qualifications', ['name' => $name, 'is_active' => true]);
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(QualificationSeeder::class);
        $this->seed(QualificationSeeder::class);

        $this->assertSame(6, Qualification::count());
    }
}
