<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DeviceStorage: string implements HasLabel
{
    case NoStorage = 'no_storage';
    case HardCase = 'hard_case';
    case SoftCase = 'soft_case';
    case Cabinet = 'cabinet';

    public function getLabel(): string
    {
        return match ($this) {
            self::NoStorage => 'No storage',
            self::HardCase => 'Hard case',
            self::SoftCase => 'Soft case',
            self::Cabinet => 'Cabinet',
        };
    }
}
