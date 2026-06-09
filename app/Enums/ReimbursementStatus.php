<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReimbursementStatus: string implements HasColor, HasLabel
{
    case Submitted = 'submitted';
    case ManagerApproved = 'manager_approved';
    case AccountsNotified = 'accounts_notified';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::ManagerApproved => 'Manager approved',
            self::AccountsNotified => 'Accounts notified',
            self::Rejected => 'Rejected',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::ManagerApproved => 'warning',
            self::AccountsNotified => 'success',
            self::Rejected => 'danger',
        };
    }
}
