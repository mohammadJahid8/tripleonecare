<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use Filament\Widgets\StatsOverviewWidget as BaseStatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FakStatsWidget extends BaseStatsOverviewWidget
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
        $totalKits = KitInstance::query()->count();

        $auditsThisMonth = KitAudit::query()
            ->whereBetween('audit_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $pendingWarehouse = KitAuditItem::query()
            ->pendingWarehouseReplacement()
            ->count();

        $kitsOverdue = $this->countKitsOverdue();

        return [
            Stat::make('Total kits', $totalKits)
                ->icon('heroicon-o-briefcase')
                ->color('primary'),
            Stat::make('Audits this month', $auditsThisMonth)
                ->description(now()->format('F Y'))
                ->icon('heroicon-o-clipboard-document-check')
                ->color('primary'),
            Stat::make('Pending warehouse', $pendingWarehouse)
                ->description($pendingWarehouse > 0 ? 'Awaiting fulfilment' : 'Queue clear')
                ->icon('heroicon-o-truck')
                ->color($pendingWarehouse > 0 ? 'warning' : 'primary'),
            Stat::make('Kits overdue', $kitsOverdue)
                ->description($kitsOverdue > 0 ? 'Needs attention' : 'On schedule')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($kitsOverdue > 0 ? 'danger' : 'primary'),
        ];
    }

    protected function countKitsOverdue(): int
    {
        $today = now()->toDateString();

        return KitInstance::query()
            ->where(function ($query) use ($today): void {
                $query->whereDoesntHave('kitAudits')
                    ->orWhereHas('kitAudits', function ($auditQuery) use ($today): void {
                        $auditQuery->whereRaw(
                            'audit_date = (SELECT MAX(a2.audit_date) FROM kit_audits a2 WHERE a2.kit_instance_id = kit_audits.kit_instance_id AND a2.deleted_at IS NULL)'
                        )
                            ->whereDate('next_audit_date', '<', $today);
                    });
            })
            ->count();
    }
}
