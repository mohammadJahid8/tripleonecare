<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum YesNo: string implements HasColor, HasLabel
{
    case Yes = 'yes';
    case No = 'no';

    public function getLabel(): string
    {
        return match ($this) {
            self::Yes => 'Yes',
            self::No => 'No',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Yes => 'success',
            self::No => 'gray',
        };
    }
}
