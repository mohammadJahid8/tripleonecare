<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\AedDevice;
use Filament\Widgets\ChartWidget;

class AedManufacturerChartWidget extends ChartWidget
{
    use HasShieldVisibility;

    protected ?string $heading = 'Devices by manufacturer';

    protected int|string|array $columnSpan = ['default' => 'full', 'md' => 6];

    protected ?string $maxHeight = '280px';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $rows = AedDevice::query()
            ->selectRaw('COALESCE(manufacturer, "Unknown") as manufacturer, COUNT(*) as cnt')
            ->groupBy('manufacturer')
            ->orderByDesc('cnt')
            ->get();

        return [
            'datasets' => [[
                'label' => 'Devices',
                'data' => $rows->pluck('cnt')->all(),
                'backgroundColor' => [
                    '#2a2769', '#f9c81d', '#4a4789', '#fbd64d',
                    '#6a679a', '#fdde7d', '#8a87ab', '#fee5ad',
                ],
            ]],
            'labels' => $rows->pluck('manufacturer')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
