<?php

namespace Database\Factories;

use App\Models\KitAudit;
use App\Models\KitAuditItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitAuditItem>
 */
class KitAuditItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kit_audit_id' => KitAudit::factory(),
            'item_name' => fake()->randomElement(['Bandages', 'Antiseptic Wipes', 'Gauze Pads', 'Burn Gel', 'Plasters']),
            'required_qty' => 5,
            'qty_found' => 5,
            'action' => 'ok',
            'photo' => null,
            'fulfilled_at' => null,
        ];
    }
}
