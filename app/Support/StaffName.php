<?php

namespace App\Support;

use App\Models\User;

class StaffName
{
    public static function full(?User $user): string
    {
        if (! $user instanceof User) {
            return '';
        }

        return trim($user->staffProfile?->full_name ?: ($user->name ?? ''));
    }

    /**
     * Split the display name into first name and surname (surname is everything
     * after the first space). Used for timesheet display and CSV export.
     *
     * @return array{first: string, surname: string}
     */
    public static function parts(?User $user): array
    {
        $full = self::full($user);

        if ($full === '') {
            return ['first' => '', 'surname' => ''];
        }

        $position = strpos($full, ' ');

        if ($position === false) {
            return ['first' => $full, 'surname' => ''];
        }

        return [
            'first' => substr($full, 0, $position),
            'surname' => trim(substr($full, $position + 1)),
        ];
    }
}
