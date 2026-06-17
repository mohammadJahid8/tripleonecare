<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CostedTo: string implements HasLabel
{
    case Training = 'training';
    case Events = 'events';
    case OnsiteServices = 'onsite_services';
    case Travel = 'travel';
    case Admin = 'admin';
    case Setup = 'setup';

    public function getLabel(): string
    {
        return match ($this) {
            self::Training => 'Training',
            self::Events => 'Events',
            self::OnsiteServices => 'Onsite Services',
            self::Travel => 'Travel',
            self::Admin => 'Admin Time',
            self::Setup => 'Setup Time',
        };
    }

    /**
     * Whether the start/end time, break and worked-hours fields apply to this
     * category. Every category now captures time, including Travel: the
     * Travel-only Google distance/time integration was dropped, so travel time
     * is entered manually with the same start/end/break fields as the rest.
     */
    public function tracksTime(): bool
    {
        return true;
    }
}
