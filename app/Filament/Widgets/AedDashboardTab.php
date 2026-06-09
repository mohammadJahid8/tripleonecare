<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use Filament\Widgets\Widget;

class AedDashboardTab extends Widget
{
    use HasShieldVisibility;

    protected string $view = 'filament.widgets.aed-dashboard-tab';

    protected int|string|array $columnSpan = 'full';

    public function getDisplayName(): string
    {
        return 'AED Dashboard';
    }
}
