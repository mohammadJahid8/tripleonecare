<?php

namespace App\Filament\Hr\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;

class HrSettingsCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'HR Settings';

    protected static ?int $navigationSort = 9999;

    protected static bool $shouldRegisterNavigation = false;

    public static function getSlug(?Panel $panel = null): string
    {
        return 'settings';
    }
}
