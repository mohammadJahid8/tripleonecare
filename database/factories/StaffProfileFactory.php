<?php

namespace Database\Factories;

use App\Enums\EmploymentContractType;
use App\Models\StaffProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffProfile>
 */
class StaffProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'personal_email' => fake()->safeEmail(),
            'work_email' => fake()->safeEmail(),
            'mobile_number' => fake()->phoneNumber(),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_number' => fake()->phoneNumber(),
            'home_address' => fake()->address(),
            'willing_to_travel' => fake()->boolean(),
            'airpoints_number' => fake()->bothify('AP#####'),
            'qantas_number' => fake()->bothify('QF#####'),
            'employment_contract_type' => fake()->randomElement(EmploymentContractType::cases())->value,
            'start_date' => fake()->date(),
        ];
    }
}
