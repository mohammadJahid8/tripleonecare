<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use VodafoneZiggoNL\MultiWidget\MultiWidget;

class MainMultiWidget extends MultiWidget
{
    use HasShieldVisibility;

    public array $widgets = [
        DashboardTab::class,
        AedDashboardTab::class,
        FakDashboardTab::class,
    ];

    public function shouldPersistMultiWidgetTabsInSession(): bool
    {
        return true;
    }
}
