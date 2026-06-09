<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ContactSource: string implements HasLabel
{
    case Website = 'website';
    case Referral = 'referral';
    case ColdCall = 'cold_call';
    case Event = 'event';
    case Inbound = 'inbound';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::Referral => 'Referral',
            self::ColdCall => 'Cold Call',
            self::Event => 'Event',
            self::Inbound => 'Inbound',
            self::Other => 'Other',
        };
    }
}
