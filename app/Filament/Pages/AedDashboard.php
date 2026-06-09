<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class AedDashboard extends Page
{
    use HasShieldVisibility;

    protected string $view = 'filament.pages.aed-dashboard';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'AED';

    protected static ?string $title = 'AED Dashboard';

    protected static ?string $navigationLabel = 'AED Dashboard';

    protected static ?int $navigationSort = 0;

    public function getHeading(): string
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTiles(): array
    {
        $devicesOverdue = $this->countDevicesOverdue();
        $upcomingAudits = $this->countAuditsDueWithin(30);
        $padsExpiring = $this->countConsumablesExpiring('pads', 30);
        $batteriesExpiring = $this->countConsumablesExpiring('battery', 30);

        return [
            [
                'label' => 'Active devices',
                'value' => AedDevice::query()->count(),
                'sub' => 'across client sites',
                'icon' => Heroicon::OutlinedHeart,
            ],
            [
                'label' => 'Audits this month',
                'value' => AedAudit::query()
                    ->whereBetween('audit_date', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count(),
                'sub' => now()->format('F Y'),
                'icon' => Heroicon::OutlinedClipboardDocumentCheck,
            ],
            [
                'label' => 'Devices overdue',
                'value' => $devicesOverdue,
                'sub' => $devicesOverdue > 0 ? 'needs attention' : 'on schedule',
                'icon' => Heroicon::OutlinedExclamationTriangle,
            ],
            [
                'label' => 'Pads expiring',
                'value' => $padsExpiring,
                'sub' => 'within 30 days',
                'icon' => Heroicon::OutlinedBoltSlash,
            ],
            [
                'label' => 'Batteries expiring',
                'value' => $batteriesExpiring,
                'sub' => 'within 30 days',
                'icon' => Heroicon::OutlinedBattery50,
            ],
            [
                'label' => 'Upcoming audits',
                'value' => $upcomingAudits,
                'sub' => 'within 30 days',
                'icon' => Heroicon::OutlinedCalendarDays,
            ],
        ];
    }

    /**
     * @return Collection<int, AedAudit>
     */
    public function getUpcomingAudits(): Collection
    {
        return AedAudit::query()
            ->with(['device.customerLocation:id,name', 'device:id,serial,manufacturer,model,customer_location_id'])
            ->whereNotNull('next_audit_date')
            ->whereDate('next_audit_date', '>=', today())
            ->whereDate('next_audit_date', '<=', now()->addDays(90))
            ->orderBy('next_audit_date')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, AedAudit>
     */
    public function getRecentAudits(): Collection
    {
        return AedAudit::query()
            ->with(['device:id,serial,manufacturer,model', 'auditor:id,name'])
            ->orderByDesc('audit_date')
            ->limit(8)
            ->get();
    }

    public function getAuditUrl(AedAudit $audit): string
    {
        try {
            return AedAuditResource::getUrl('edit', ['record' => $audit]);
        } catch (\Throwable) {
            return '#';
        }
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
