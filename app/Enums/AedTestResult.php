<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AedTestResult: string implements HasColor, HasLabel
{
    case Pass = 'pass';
    case Fail = 'fail';
    case AttentionRequired = 'attention_required';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pass => 'Pass',
            self::Fail => 'Fail',
            self::AttentionRequired => 'Attention required',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pass => 'success',
            self::Fail => 'danger',
            self::AttentionRequired => 'warning',
        };
    }
}
