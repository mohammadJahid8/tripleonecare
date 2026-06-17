<?php

namespace App\Support;

use App\Enums\YesNo;
use App\Models\AedAudit;
use App\Models\AedConsumable;
use Illuminate\Support\Carbon;

/**
 * Turns the battery / pads fields captured on an AED audit into AedConsumable
 * records on the device, so they flow into the warehouse "AED Consumables"
 * expiring/replacement queue. Also reports which consumables are expired or
 * expiring within 30 days of the test date (the warehouse replacement window).
 */
class AedConsumableSync
{
    private const REPLACEMENT_WINDOW_DAYS = 30;

    /**
     * Upsert battery + pads (+ additional pads) consumables for the audited device.
     */
    public static function fromAudit(AedAudit $audit): void
    {
        $deviceId = $audit->aed_device_id;

        if ($deviceId === null) {
            return;
        }

        self::upsert($deviceId, 'battery', $audit->battery_lot_serial, $audit->battery_expiry_date);
        self::upsert($deviceId, 'pads', $audit->pads_lot_no, $audit->pads_expiry_date);

        if ($audit->additional_pads === YesNo::Yes) {
            self::upsert($deviceId, 'pads', $audit->additional_pads_lot_no, $audit->additional_pads_expiry_date);
        }
    }

    /**
     * Battery / pads that are expired or expiring within 30 days of the test date.
     *
     * @return list<array{label: string, serial: ?string, expiry: ?Carbon}>
     */
    public static function dueForReplacement(AedAudit $audit): array
    {
        $cutoff = ($audit->audit_date ?? Carbon::now())->copy()->addDays(self::REPLACEMENT_WINDOW_DAYS);

        $candidates = [
            ['label' => 'Battery', 'serial' => $audit->battery_lot_serial, 'expiry' => $audit->battery_expiry_date],
            ['label' => 'Pads', 'serial' => $audit->pads_lot_no, 'expiry' => $audit->pads_expiry_date],
        ];

        if ($audit->additional_pads === YesNo::Yes) {
            $candidates[] = ['label' => 'Additional pads', 'serial' => $audit->additional_pads_lot_no, 'expiry' => $audit->additional_pads_expiry_date];
        }

        return array_values(array_filter(
            $candidates,
            fn (array $c): bool => $c['expiry'] instanceof Carbon && $c['expiry']->lessThanOrEqualTo($cutoff),
        ));
    }

    private static function upsert(int $deviceId, string $kind, ?string $serial, ?Carbon $expiry): void
    {
        // Nothing meaningful to record.
        if ($expiry === null && ($serial === null || $serial === '')) {
            return;
        }

        AedConsumable::updateOrCreate(
            [
                'aed_device_id' => $deviceId,
                'kind' => $kind,
                'serial' => $serial !== '' ? $serial : null,
                'replaced_at' => null,
            ],
            [
                'expiry_date' => $expiry,
            ],
        );
    }
}
