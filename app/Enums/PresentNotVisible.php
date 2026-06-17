<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PresentNotVisible: string implements HasColor, HasLabel
{
    case Present = 'present';
    case NotVisible = 'not_visible';

    public function getLabel(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::NotVisible => 'Not Visible',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::NotVisible => 'danger',
        };
    }
}
