<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PayGroup: string implements HasLabel
{
    case Fortnightly = 'fortnightly';
    case Monthly = 'monthly';

    public function getLabel(): string
    {
        return match ($this) {
            self::Fortnightly => 'Fortnightly',
            self::Monthly => 'Monthly',
        };
    }
}
