<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\KitInstance;
use Filament\Widgets\ChartWidget;

class FakKitTypeChartWidget extends ChartWidget
{
    use HasShieldVisibility;

    protected ?string $heading = 'Kits by type';

    protected int|string|array $columnSpan = ['default' => 'full', 'md' => 6];

    protected ?string $maxHeight = '280px';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $rows = KitInstance::query()
            ->join('kit_types', 'kit_instances.kit_type_id', '=', 'kit_types.id')
            ->selectRaw('kit_types.name as type_name, COUNT(*) as cnt')
            ->groupBy('kit_types.name')
            ->orderByDesc('cnt')
            ->get();

        return [
            'datasets' => [[
                'label' => 'Kits',
                'data' => $rows->pluck('cnt')->all(),
                'backgroundColor' => [
                    '#2a2769', '#f9c81d', '#4a4789', '#fbd64d',
                    '#6a679a', '#fdde7d', '#8a87ab', '#fee5ad',
                ],
            ]],
            'labels' => $rows->pluck('type_name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
