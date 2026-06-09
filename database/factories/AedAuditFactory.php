<?php

namespace Database\Factories;

use App\Models\AedAudit;
use App\Models\AedDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AedAudit>
 */
class AedAuditFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aed_device_id' => AedDevice::factory(),
            'auditor_user_id' => User::factory(),
            'audit_date' => now()->format('Y-m-d'),
            'next_audit_date' => null,
            'joules_test_result' => 'PASS',
            'notes' => null,
            'photos' => null,
        ];
    }
}
