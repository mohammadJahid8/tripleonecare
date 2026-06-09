<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\HasShieldVisibility;
use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use Filament\Widgets\StatsOverviewWidget as BaseStatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AedStatsWidget extends BaseStatsOverviewWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $totalDevices = AedDevice::query()->count();
        $devicesOverdue = $this->countDevicesOverdue();
        $upcomingAudits = $this->countAuditsDueWithin(30);
        $padsExpiring = $this->countConsumablesExpiring('pads', 30);
        $batteriesExpiring = $this->countConsumablesExpiring('battery', 30);

        $auditsThisMonth = AedAudit::query()
            ->whereBetween('audit_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return [
            Stat::make('Active devices', $totalDevices)
                ->description('Across all client sites')
                ->icon('heroicon-o-heart')
                ->color('primary'),
            Stat::make('Audits this month', $auditsThisMonth)
                ->description(now()->format('F Y'))
                ->icon('heroicon-o-clipboard-document-check')
                ->color('primary'),
            Stat::make('Devices overdue', $devicesOverdue)
                ->description($devicesOverdue > 0 ? 'Needs attention' : 'On schedule')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($devicesOverdue > 0 ? 'danger' : 'primary'),
            Stat::make('Pads expiring (≤30d)', $padsExpiring)
                ->description('Replace before expiry')
                ->icon('heroicon-o-bolt-slash')
                ->color($padsExpiring > 0 ? 'warning' : 'primary'),
            Stat::make('Batteries expiring (≤30d)', $batteriesExpiring)
                ->description('Replace before expiry')
                ->icon('heroicon-o-battery-50')
                ->color($batteriesExpiring > 0 ? 'warning' : 'primary'),
            Stat::make('Upcoming audits (≤30d)', $upcomingAudits)
                ->description('Schedule visits')
                ->icon('heroicon-o-calendar-days')
                ->color($upcomingAudits > 0 ? 'info' : 'primary'),
        ];
    }

    protected function countConsumablesExpiring(string $kind, int $days): int
    {
        return AedConsumable::query()
            ->current()
            ->where('kind', $kind)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString())
            ->count();
    }

    protected function countDevicesOverdue(): int
    {
        $today = now()->toDateString();

        return AedDevice::query()
            ->where(function ($query) use ($today): void {
                $query->whereDoesntHave('aedAudits')
                    ->orWhereHas('aedAudits', function ($auditQuery) use ($today): void {
                        $auditQuery->whereRaw(
                            'audit_date = (SELECT MAX(a2.audit_date) FROM aed_audits a2 WHERE a2.aed_device_id = aed_audits.aed_device_id AND a2.deleted_at IS NULL)'
                        )
                            ->whereDate('next_audit_date', '<', $today);
                    });
            })
            ->count();
    }

    protected function countAuditsDueWithin(int $days): int
    {
        $today = now()->toDateString();
        $cutoff = now()->addDays($days)->toDateString();

        return AedDevice::query()
            ->whereHas('aedAudits', function ($auditQuery) use ($today, $cutoff): void {
                $auditQuery->whereRaw(
                    'audit_date = (SELECT MAX(a2.audit_date) FROM aed_audits a2 WHERE a2.aed_device_id = aed_audits.aed_device_id AND a2.deleted_at IS NULL)'
                )
                    ->whereDate('next_audit_date', '>=', $today)
                    ->whereDate('next_audit_date', '<=', $cutoff);
            })
            ->count();
    }
}
