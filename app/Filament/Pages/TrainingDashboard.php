<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\Setting;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class TrainingDashboard extends Page
{
    use HasShieldVisibility;

    protected string $view = 'filament.pages.training-dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Training';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Digital Assessment';

    protected static ?string $navigationLabel = 'Digital Assessment';

    public function getHeading(): string
    {
        return '';
    }

    public function getTrainingPlatformUrl(): ?string
    {
        $url = Setting::get('training_platform_url');

        return is_string($url) && $url !== '' ? $url : null;
    }

    public function getTrainingPlatformLabel(): string
    {
        return Setting::get('training_platform_label', 'External Training Platform');
    }
}
