<?php

namespace Database\Factories;

use App\Models\KitAudit;
use App\Models\KitInstance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitAudit>
 */
class KitAuditFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kit_instance_id' => KitInstance::factory(),
            'auditor_user_id' => User::factory(),
            'audit_date' => now()->format('Y-m-d'),
            'next_audit_date' => null,
            'notes' => null,
            'photos' => null,
        ];
    }
}
