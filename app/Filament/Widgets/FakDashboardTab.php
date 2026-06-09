<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use Filament\Widgets\Widget;

class FakDashboardTab extends Widget
{
    use HasShieldVisibility;

    protected string $view = 'filament.widgets.fak-dashboard-tab';

    protected int|string|array $columnSpan = 'full';

    public function getDisplayName(): string
    {
        return 'FAK Dashboard';
    }
}
