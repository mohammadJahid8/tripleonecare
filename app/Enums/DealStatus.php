<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DealStatus: string implements HasColor, HasLabel
{
    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';
    case Abandoned = 'abandoned';

    public function getLabel(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Won => 'Won',
            self::Lost => 'Lost',
            self::Abandoned => 'Abandoned',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'primary',
            self::Won => 'success',
            self::Lost => 'danger',
            self::Abandoned => 'gray',
        };
    }
}
