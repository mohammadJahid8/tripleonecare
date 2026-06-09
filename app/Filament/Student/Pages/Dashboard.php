<?php

namespace App\Filament\Student\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;

class Dashboard extends Page
{
    protected string $view = 'filament.student.pages.dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $title = 'Student Portal';

    protected static ?string $navigationLabel = 'Dashboard';

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }
}
