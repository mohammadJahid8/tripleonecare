<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use Filament\Widgets\Widget;

class DashboardTab extends Widget
{
    use HasShieldVisibility;

    protected string $view = 'filament.widgets.dashboard-tab';

    protected int|string|array $columnSpan = 'full';

    public function getDisplayName(): string
    {
        return 'Dashboard';
    }
}
