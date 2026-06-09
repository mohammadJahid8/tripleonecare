<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\AedConsumable;
use App\Models\KitAuditItem;
use Filament\Widgets\StatsOverviewWidget as BaseStatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WarehouseStatsWidget extends BaseStatsOverviewWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $pendingFak = KitAuditItem::query()->pendingWarehouseReplacement()->count();
        $padsExpiring = $this->countConsumablesExpiring('pads', 30);
        $batteriesExpiring = $this->countConsumablesExpiring('battery', 30);
        $padsExpired = AedConsumable::query()
            ->current()
            ->where('kind', 'pads')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->count();

        return [
            Stat::make('Pending FAK items', $pendingFak)
                ->description($pendingFak > 0 ? 'Awaiting stock dispatch' : 'Queue clear')
                ->icon('heroicon-o-truck')
                ->color($pendingFak > 0 ? 'warning' : 'primary'),
            Stat::make('Pads expiring (≤30d)', $padsExpiring)
                ->description('Schedule replacement')
                ->icon('heroicon-o-bolt-slash')
                ->color($padsExpiring > 0 ? 'warning' : 'primary'),
            Stat::make('Batteries expiring (≤30d)', $batteriesExpiring)
                ->description('Schedule replacement')
                ->icon('heroicon-o-battery-50')
                ->color($batteriesExpiring > 0 ? 'warning' : 'primary'),
            Stat::make('AED pads expired', $padsExpired)
                ->description($padsExpired > 0 ? 'Urgent — replace now' : 'All current')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($padsExpired > 0 ? 'danger' : 'primary'),
        ];
    }

    protected function countConsumablesExpiring(string $kind, int $days): int
    {
        return AedConsumable::query()
            ->current()
            ->where('kind', $kind)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString())
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->count();
    }
}
