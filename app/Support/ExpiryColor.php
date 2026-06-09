<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ExpiryColor
{
    /**
     * Map an expiry/due date to a Filament color name.
     *
     * Returns one of: 'danger' | 'warning' | 'success' | 'gray'.
     */
    public static function forDate(?CarbonInterface $date): string
    {
        if ($date === null) {
            return 'gray';
        }

        $now = Carbon::now();

        if ($date->lessThanOrEqualTo($now)) {
            return 'danger';
        }

        $daysUntil = $now->diffInDays($date, false);

        if ($daysUntil <= 30) {
            return 'danger';
        }

        if ($daysUntil <= 90) {
            return 'warning';
        }

        return 'success';
    }

    /**
     * User-facing label for an expiry/due date.
     *
     * Examples: "Expired 4 days ago", "Due today", "Due in 12 days", "—".
     */
    public static function forDateLabel(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '—';
        }

        $now = Carbon::now()->startOfDay();
        $target = Carbon::instance($date->toDateTime())->startOfDay();
        $diffInDays = (int) $now->diffInDays($target, false);

        if ($diffInDays === 0) {
            return 'Due today';
        }

        if ($diffInDays < 0) {
            $abs = abs($diffInDays);
            $unit = $abs === 1 ? 'day' : 'days';

            return "Expired {$abs} {$unit} ago";
        }

        $unit = $diffInDays === 1 ? 'day' : 'days';

        return "Due in {$diffInDays} {$unit}";
    }
}
