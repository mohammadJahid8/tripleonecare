<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Icons\Heroicon;
use Wezlo\FilamentKanban\Contracts\KanbanStatusEnum;

enum TaskStatus: string implements HasIcon, KanbanStatusEnum
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function getLabel(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::Done => 'Done',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'gray',
            self::InProgress => 'info',
            self::Done => 'success',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Open => Heroicon::OutlinedInbox,
            self::InProgress => Heroicon::OutlinedClock,
            self::Done => Heroicon::OutlinedCheckCircle,
        };
    }

    public function getAllowedTransitions(): ?array
    {
        return match ($this) {
            self::Open => [self::InProgress, self::Done],
            self::InProgress => [self::Open, self::Done],
            self::Done => [self::Open, self::InProgress],
        };
    }

    public function getWipLimit(): ?int
    {
        return null;
    }
}
