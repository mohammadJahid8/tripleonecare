<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserType: string implements HasColor, HasLabel
{
    case Admin = 'admin';
    case Employee = 'employee';
    case Student = 'student';
    case Candidate = 'candidate';
    case Customer = 'customer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Employee => 'Employee',
            self::Student => 'Student',
            self::Candidate => 'Candidate',
            self::Customer => 'Customer',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Employee => 'primary',
            self::Student => 'info',
            self::Candidate => 'warning',
            self::Customer => 'success',
        };
    }
}
