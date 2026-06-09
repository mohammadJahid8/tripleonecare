<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\KitAudits\KitAuditResource;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class FakDashboard extends Page
{
    use HasShieldVisibility;

    protected string $view = 'filament.pages.fak-dashboard';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'FAK';

    protected static ?string $title = 'FAK Dashboard';

    protected static ?string $navigationLabel = 'FAK Dashboard';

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
        $kitsOverdue = $this->countKitsOverdue();
        $pendingWarehouse = KitAuditItem::query()->pendingWarehouseReplacement()->count();

        return [
            [
                'label' => 'Total kits',
                'value' => KitInstance::query()->count(),
                'sub' => 'in service',
                'icon' => Heroicon::OutlinedBriefcase,
            ],
            [
                'label' => 'Audits this month',
                'value' => KitAudit::query()
                    ->whereBetween('audit_date', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count(),
                'sub' => now()->format('F Y'),
                'icon' => Heroicon::OutlinedClipboardDocumentCheck,
            ],
            [
                'label' => 'Pending warehouse',
                'value' => $pendingWarehouse,
                'sub' => $pendingWarehouse > 0 ? 'awaiting fulfilment' : 'queue clear',
                'icon' => Heroicon::OutlinedTruck,
            ],
            [
                'label' => 'Kits overdue',
                'value' => $kitsOverdue,
                'sub' => $kitsOverdue > 0 ? 'needs attention' : 'on schedule',
                'icon' => Heroicon::OutlinedExclamationTriangle,
            ],
        ];
    }

    /**
     * @return Collection<int, KitAudit>
     */
    public function getUpcomingAudits(): Collection
    {
        return KitAudit::query()
            ->with(['kitInstance.kitType:id,name', 'kitInstance.customerLocation:id,name'])
            ->whereNotNull('next_audit_date')
            ->whereDate('next_audit_date', '>=', today())
            ->whereDate('next_audit_date', '<=', now()->addDays(90))
            ->orderBy('next_audit_date')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, KitAudit>
     */
    public function getRecentAudits(): Collection
    {
        return KitAudit::query()
            ->with(['kitInstance.kitType:id,name', 'kitInstance.customerLocation:id,name', 'auditor:id,name'])
            ->orderByDesc('audit_date')
            ->limit(8)
            ->get();
    }

    public function getAuditUrl(KitAudit $audit): string
    {
        try {
            return KitAuditResource::getUrl('edit', ['record' => $audit]);
        } catch (\Throwable) {
            return '#';
        }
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
