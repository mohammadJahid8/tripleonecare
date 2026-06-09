<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum CrmActivityType: string implements HasColor, HasIcon, HasLabel
{
    case Call = 'call';
    case Email = 'email';
    case Meeting = 'meeting';
    case Note = 'note';

    public function getLabel(): string
    {
        return match ($this) {
            self::Call => 'Call',
            self::Email => 'Email',
            self::Meeting => 'Meeting',
            self::Note => 'Note',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Call => 'success',
            self::Email => 'info',
            self::Meeting => 'warning',
            self::Note => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Call => Heroicon::OutlinedPhone,
            self::Email => Heroicon::OutlinedEnvelope,
            self::Meeting => Heroicon::OutlinedCalendarDays,
            self::Note => Heroicon::OutlinedPencilSquare,
        };
    }
}
