<?php

namespace Database\Factories;

use App\Models\AedAudit;
use App\Models\AedAuditConsumableSnapshot;
use App\Models\AedConsumable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AedAuditConsumableSnapshot>
 */
class AedAuditConsumableSnapshotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aed_audit_id' => AedAudit::factory(),
            'aed_consumable_id' => AedConsumable::factory(),
        ];
    }
}
