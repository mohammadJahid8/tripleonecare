<?php

namespace App\Filament\Pages;

use App\Authorization\CanonicalRoles;
use App\Enums\AllowanceSubmissionStatus;
use App\Enums\CostedTo;
use App\Enums\DealStatus;
use App\Enums\TimesheetStatus;
use App\Filament\Pages\Warehouse\AedConsumablesQueue;
use App\Filament\Pages\Warehouse\FakReplacementsQueue;
use App\Filament\Resources\AedAudits\AedAuditResource;
use App\Filament\Resources\AedDevices\AedDeviceResource;
use App\Filament\Resources\Allowances\AllowanceResource;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Deals\DealResource;
use App\Filament\Resources\FirstAidAudits\FirstAidAuditResource;
use App\Filament\Resources\KitAudits\KitAuditResource;
use App\Filament\Resources\Tasks\TaskResource;
use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Models\AedAudit;
use App\Models\AedConsumable;
use App\Models\AedDevice;
use App\Models\Allowance;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\Deal;
use App\Models\FirstAidAudit;
use App\Models\KitAudit;
use App\Models\KitAuditItem;
use App\Models\KitInstance;
use App\Models\Setting;
use App\Models\Task;
use App\Models\Timesheet;
use App\Models\TimesheetEntry;
use App\Models\User;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class HomeDashboard extends Dashboard
{
    protected string $view = 'filament.pages.home-dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    public string $tab = 'overview';

    public function getHeading(): string
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [];
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['overview', 'timesheets', 'sales', 'aed', 'fak', 'warehouse'], true) ? $tab : 'overview';
    }

    /**
     * @return array<int, array{key: string, label: string, icon: \BackedEnum}>
     */
    public function getTabs(): array
    {
        $tabs = [
            ['key' => 'overview', 'label' => 'Overview', 'icon' => Heroicon::OutlinedSquares2x2],
        ];

        $user = Auth::user();

        if ($this->canViewTimesheetsTab()) {
            $tabs[] = ['key' => 'timesheets', 'label' => 'Timesheets', 'icon' => Heroicon::OutlinedClock];
        }

        if ($user?->can('View:SalesDashboard')) {
            $tabs[] = ['key' => 'sales', 'label' => 'Sales', 'icon' => Heroicon::OutlinedChartBar];
        }

        if ($user?->can('View:AedDashboard')) {
            $tabs[] = ['key' => 'aed', 'label' => 'AED', 'icon' => Heroicon::OutlinedHeart];
        }

        if ($user?->can('View:FakDashboard')) {
            $tabs[] = ['key' => 'fak', 'label' => 'FAK', 'icon' => Heroicon::OutlinedClipboardDocumentCheck];
        }

        if ($user?->can('View:WarehouseDashboard')) {
            $tabs[] = ['key' => 'warehouse', 'label' => 'Warehouse', 'icon' => Heroicon::OutlinedBuildingStorefront];
        }

        return $tabs;
    }

    public function getGreeting(): string
    {
        $hour = now()->hour;
        $part = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };

        $name = Auth::user()?->name ?? 'there';

        return "{$part}, {$name}.";
    }

    public function getBrandName(): string
    {
        return Setting::get('site_name', 'Triple One Care');
    }

    // ====================================================================
    // OVERVIEW tab
    // ====================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getOverviewTiles(): array
    {
        return $this->filterByPermission([
            [
                'label' => 'Customers',
                'value' => fn () => Contact::query()->count(),
                'sub' => 'active contacts',
                'icon' => Heroicon::OutlinedUsers,
                'url' => self::safeUrl(ContactResource::class),
                'permission' => 'ViewAny:Contact',
            ],
            [
                'label' => 'Deals',
                'value' => fn () => Deal::query()->where('status', DealStatus::Open->value)->count(),
                'sub' => 'open in pipeline',
                'icon' => Heroicon::OutlinedCurrencyDollar,
                'url' => self::safeUrl(DealResource::class),
                'permission' => 'ViewAny:Deal',
            ],
            [
                'label' => 'Allowances',
                'value' => fn () => Allowance::query()
                    ->where('status', AllowanceSubmissionStatus::Submitted->value)
                    ->count(),
                'sub' => 'awaiting approval',
                'icon' => Heroicon::OutlinedDocumentText,
                'url' => self::safeUrl(AllowanceResource::class),
                'permission' => 'ViewAny:Allowance',
            ],
            [
                'label' => 'Warehouse',
                'value' => fn () => KitAuditItem::query()->pendingWarehouseReplacement()->count(),
                'sub' => 'FAK items to ship',
                'icon' => Heroicon::OutlinedCube,
                'url' => self::safePageUrl(FakReplacementsQueue::class),
                'permission' => 'View:FakReplacementsQueue',
            ],
            [
                'label' => 'AED',
                'value' => fn () => AedConsumable::query()
                    ->current()
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
                    ->count(),
                'sub' => 'expiring ≤ 30 days',
                'icon' => Heroicon::OutlinedBolt,
                'url' => self::safePageUrl(AedConsumablesQueue::class),
                'permission' => 'View:AedConsumablesQueue',
            ],
            [
                'label' => 'Audits',
                'value' => fn () => FirstAidAudit::query()->count(),
                'sub' => 'recent audits',
                'icon' => Heroicon::OutlinedShieldCheck,
                'url' => self::safeUrl(FirstAidAuditResource::class),
                'permission' => 'ViewAny:FirstAidAudit',
            ],
        ]);
    }

    public function canViewMyTasks(): bool
    {
        return Auth::user()?->can('ViewAny:Task') ?? false;
    }

    public function canViewMyDeals(): bool
    {
        return Auth::user()?->can('ViewAny:Deal') ?? false;
    }

    public function canViewActivity(): bool
    {
        return Auth::user()?->can('ViewAny:Deal') ?? false;
    }

    /**
     * @return Collection<int, Task>
     */
    public function getMyTasks(): Collection
    {
        $userId = Auth::id();

        if ($userId === null) {
            return new Collection;
        }

        return Task::query()
            ->open()
            ->where('assignee_id', $userId)
            ->with('assignedBy:id,name')
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, Deal>
     */
    public function getMyDeals(): Collection
    {
        $userId = Auth::id();

        if ($userId === null) {
            return new Collection;
        }

        return Deal::query()
            ->where('status', DealStatus::Open->value)
            ->where('owner_id', $userId)
            ->with(['contact:id,name', 'stage:id,name,color'])
            ->orderByRaw('expected_close_at IS NULL, expected_close_at ASC')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, CrmActivity>
     */
    public function getRecentActivity(): Collection
    {
        return CrmActivity::query()
            ->with(['user:id,name', 'subject'])
            ->orderByDesc('occurred_at')
            ->limit(8)
            ->get();
    }

    public function getTaskUrl(Task $task): string
    {
        try {
            return TaskResource::getUrl('edit', ['record' => $task]);
        } catch (\Throwable) {
            return '#';
        }
    }

    public function getDealUrl(Deal $deal): string
    {
        try {
            return DealResource::getUrl('edit', ['record' => $deal]);
        } catch (\Throwable) {
            return '#';
        }
    }

    // ====================================================================
    // TIMESHEETS tab (managers / admins only)
    // ====================================================================

    public function canViewTimesheetsTab(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        if ($user->hasAnyRole([
            CanonicalRoles::SUPER_ADMIN,
            CanonicalRoles::MANAGEMENT,
            CanonicalRoles::MANAGEMENT,
            CanonicalRoles::NSO_ADMIN,
        ])) {
            return true;
        }

        // A staff member who has direct reports is also a manager.
        return $user->directReports()->withoutGlobalScope('belongsToRegion')->exists();
    }

    /**
     * @return array<int, array{label: string, value: int|string, sub: string, icon: \BackedEnum}>
     */
    public function getTimesheetTiles(): array
    {
        $pending = TimesheetResource::getEloquentQuery()
            ->where('status', TimesheetStatus::Submitted)
            ->count();

        $hoursPending = $this->sumTimesheetWorkedHours(
            TimesheetResource::getEloquentQuery()->where('status', TimesheetStatus::Submitted),
        );

        $hoursApprovedThisMonth = $this->sumTimesheetWorkedHours(
            TimesheetResource::getEloquentQuery()
                ->where('status', TimesheetStatus::Approved)
                ->whereBetween('reviewed_at', [now()->startOfMonth(), now()->endOfMonth()]),
        );

        $approvedThisMonth = TimesheetResource::getEloquentQuery()
            ->where('status', TimesheetStatus::Approved)
            ->whereBetween('reviewed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $rejectedThisMonth = TimesheetResource::getEloquentQuery()
            ->where('status', TimesheetStatus::Rejected)
            ->whereBetween('reviewed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return [
            [
                'label' => 'Pending approval',
                'value' => $pending,
                'sub' => $pending > 0
                    ? number_format($hoursPending, 1).' hrs awaiting review'
                    : 'all caught up',
                'icon' => Heroicon::OutlinedClock,
            ],
            [
                'label' => 'Hours approved',
                'value' => number_format($hoursApprovedThisMonth, 1),
                'sub' => now()->format('F Y'),
                'icon' => Heroicon::OutlinedClipboardDocumentCheck,
            ],
            [
                'label' => 'Approved this month',
                'value' => $approvedThisMonth,
                'sub' => now()->format('F Y'),
                'icon' => Heroicon::OutlinedCheckCircle,
            ],
            [
                'label' => 'Rejected this month',
                'value' => $rejectedThisMonth,
                'sub' => now()->format('F Y'),
                'icon' => Heroicon::OutlinedXCircle,
            ],
        ];
    }

    /**
     * Worked hours this month grouped by Costed To, across submitted + approved
     * timesheets in scope. Every category is returned so the panel is consistent.
     *
     * @return array<int, array{label: string, value: string, hours: float}>
     */
    public function getTimesheetCostedToBreakdown(): array
    {
        $scopedIds = TimesheetResource::getEloquentQuery()
            ->whereIn('status', [TimesheetStatus::Submitted, TimesheetStatus::Approved])
            ->select('id');

        $sums = TimesheetEntry::query()
            ->whereIn('timesheet_id', $scopedIds)
            ->whereBetween('work_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->groupBy('costed_to')
            ->selectRaw('costed_to, SUM(worked_hours) as hours')
            ->get();

        $hoursByCategory = [];

        foreach ($sums as $row) {
            $key = $row->costed_to instanceof CostedTo
                ? $row->costed_to->value
                : (string) $row->costed_to;
            $hoursByCategory[$key] = (float) $row->hours;
        }

        return collect(CostedTo::cases())
            ->map(fn (CostedTo $category): array => [
                'label' => $category->getLabel(),
                'value' => $category->value,
                'hours' => round($hoursByCategory[$category->value] ?? 0.0, 2),
            ])
            ->sortByDesc('hours')
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Timesheet>
     */
    public function getRecentlyReviewedTimesheets(): Collection
    {
        return TimesheetResource::getEloquentQuery()
            ->whereIn('status', [TimesheetStatus::Approved, TimesheetStatus::Rejected])
            ->whereNotNull('reviewed_at')
            ->with(['user', 'reviewer'])
            ->withSum('entries', 'worked_hours')
            ->orderByDesc('reviewed_at')
            ->limit(6)
            ->get();
    }

    public function getTimesheetUrl(Timesheet $timesheet): string
    {
        try {
            return TimesheetResource::getUrl('view', ['record' => $timesheet]);
        } catch (\Throwable) {
            return '#';
        }
    }

    /**
     * @param  Builder<Timesheet>  $timesheets
     */
    private function sumTimesheetWorkedHours(Builder $timesheets): float
    {
        return (float) TimesheetEntry::query()
            ->whereIn('timesheet_id', $timesheets->select('id'))
            ->sum('worked_hours');
    }

    // ====================================================================
    // SALES tab
    // ====================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSalesTiles(): array
    {
        $base = $this->scopedSalesQuery();

        $openCount = (clone $base)->where('status', DealStatus::Open->value)->count();
        $wonThisMonth = (clone $base)
            ->where('status', DealStatus::Won->value)
            ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
        $lostThisMonth = (clone $base)
            ->where('status', DealStatus::Lost->value)
            ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
        $pipelineValue = (float) (clone $base)
            ->where('status', DealStatus::Open->value)
            ->sum('value');

        return [
            ['label' => 'Open deals', 'value' => $openCount, 'sub' => 'in pipeline', 'icon' => Heroicon::OutlinedBriefcase],
            ['label' => 'Won this month', 'value' => $wonThisMonth, 'sub' => now()->format('F Y'), 'icon' => Heroicon::OutlinedCheckCircle],
            ['label' => 'Lost this month', 'value' => $lostThisMonth, 'sub' => now()->format('F Y'), 'icon' => Heroicon::OutlinedXCircle],
            ['label' => 'Pipeline value', 'value' => 'NZ$'.number_format($pipelineValue, 0), 'sub' => 'estimated open NZD', 'icon' => Heroicon::OutlinedCurrencyDollar],
        ];
    }

    /**
     * @return Collection<int, Deal>
     */
    public function getSalesMyDeals(): Collection
    {
        $userId = Auth::id();

        if ($userId === null) {
            return new Collection;
        }

        return Deal::query()
            ->where('status', DealStatus::Open->value)
            ->where('owner_id', $userId)
            ->with(['contact:id,name', 'stage:id,name,color'])
            ->orderByRaw('expected_close_at IS NULL, expected_close_at ASC')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, CrmActivity>
     */
    public function getSalesRecentActivity(): Collection
    {
        return CrmActivity::query()
            ->with(['user:id,name', 'subject'])
            ->orderByDesc('occurred_at')
            ->limit(10)
            ->get();
    }

    private function scopedSalesQuery(): Builder
    {
        $query = Deal::query();
        $user = Auth::user();

        if ($user instanceof User
            && $user->hasRole(CanonicalRoles::NSO_ADMIN)
            && ! $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT])
        ) {
            $query->where('owner_id', $user->id);
        }

        return $query;
    }

    // ====================================================================
    // AED tab
    // ====================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAedTiles(): array
    {
        $devicesOverdue = $this->countAedDevicesOverdue();
        $upcomingAudits = $this->countAedAuditsDueWithin(30);
        $padsExpiring = $this->countConsumablesExpiring('pads', 30);
        $batteriesExpiring = $this->countConsumablesExpiring('battery', 30);

        return [
            ['label' => 'Active devices', 'value' => AedDevice::query()->count(), 'sub' => 'across client sites', 'icon' => Heroicon::OutlinedHeart],
            ['label' => 'Audits this month', 'value' => AedAudit::query()->whereBetween('audit_date', [now()->startOfMonth(), now()->endOfMonth()])->count(), 'sub' => now()->format('F Y'), 'icon' => Heroicon::OutlinedClipboardDocumentCheck],
            ['label' => 'Devices overdue', 'value' => $devicesOverdue, 'sub' => $devicesOverdue > 0 ? 'needs attention' : 'on schedule', 'icon' => Heroicon::OutlinedExclamationTriangle],
            ['label' => 'Pads expiring', 'value' => $padsExpiring, 'sub' => 'within 30 days', 'icon' => Heroicon::OutlinedBoltSlash],
            ['label' => 'Batteries expiring', 'value' => $batteriesExpiring, 'sub' => 'within 30 days', 'icon' => Heroicon::OutlinedBattery50],
            ['label' => 'Upcoming audits', 'value' => $upcomingAudits, 'sub' => 'within 30 days', 'icon' => Heroicon::OutlinedCalendarDays],
        ];
    }

    /**
     * @return Collection<int, AedAudit>
     */
    public function getAedUpcomingAudits(): Collection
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
    public function getAedRecentAudits(): Collection
    {
        return AedAudit::query()
            ->with(['device:id,serial,manufacturer,model', 'auditor:id,name'])
            ->orderByDesc('audit_date')
            ->limit(8)
            ->get();
    }

    public function getAedAuditUrl(AedAudit $audit): string
    {
        try {
            return AedAuditResource::getUrl('edit', ['record' => $audit]);
        } catch (\Throwable) {
            return '#';
        }
    }

    /**
     * Devices that are overdue for audit or have never been audited — the ones
     * behind the "Devices overdue" tile, so they can actually be seen + reached.
     *
     * @return Collection<int, AedDevice>
     */
    public function getAedDevicesNeedingAudit(): Collection
    {
        $today = now()->toDateString();

        return AedDevice::query()
            ->with('customerLocation:id,name')
            ->where(function (Builder $query) use ($today): void {
                $query->whereDoesntHave('aedAudits')
                    ->orWhereHas('aedAudits', function (Builder $auditQuery) use ($today): void {
                        $auditQuery->whereRaw(
                            'audit_date = (SELECT MAX(a2.audit_date) FROM aed_audits a2 WHERE a2.aed_device_id = aed_audits.aed_device_id AND a2.deleted_at IS NULL)'
                        )
                            ->whereDate('next_audit_date', '<', $today);
                    });
            })
            ->orderBy('serial')
            ->limit(8)
            ->get();
    }

    public function getAedDeviceUrl(AedDevice $device): string
    {
        try {
            return AedDeviceResource::getUrl('view', ['record' => $device]);
        } catch (\Throwable) {
            return '#';
        }
    }

    public function getAedDevicesNeedingAuditUrl(): string
    {
        try {
            return AedDeviceResource::getUrl('index', ['tableFilters' => ['audit_status' => ['value' => 'overdue']]]);
        } catch (\Throwable) {
            return '#';
        }
    }

    // ====================================================================
    // FAK tab
    // ====================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFakTiles(): array
    {
        $kitsOverdue = $this->countKitsOverdue();
        $pendingWarehouse = KitAuditItem::query()->pendingWarehouseReplacement()->count();

        return [
            ['label' => 'Total kits', 'value' => KitInstance::query()->count(), 'sub' => 'in service', 'icon' => Heroicon::OutlinedBriefcase],
            ['label' => 'Audits this month', 'value' => KitAudit::query()->whereBetween('audit_date', [now()->startOfMonth(), now()->endOfMonth()])->count(), 'sub' => now()->format('F Y'), 'icon' => Heroicon::OutlinedClipboardDocumentCheck],
            ['label' => 'Pending warehouse', 'value' => $pendingWarehouse, 'sub' => $pendingWarehouse > 0 ? 'awaiting fulfilment' : 'queue clear', 'icon' => Heroicon::OutlinedTruck],
            ['label' => 'Kits overdue', 'value' => $kitsOverdue, 'sub' => $kitsOverdue > 0 ? 'needs attention' : 'on schedule', 'icon' => Heroicon::OutlinedExclamationTriangle],
        ];
    }

    /**
     * @return Collection<int, KitAudit>
     */
    public function getFakUpcomingAudits(): Collection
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
    public function getFakRecentAudits(): Collection
    {
        return KitAudit::query()
            ->with(['kitInstance.kitType:id,name', 'kitInstance.customerLocation:id,name', 'auditor:id,name'])
            ->orderByDesc('audit_date')
            ->limit(8)
            ->get();
    }

    public function getFakAuditUrl(KitAudit $audit): string
    {
        try {
            return KitAuditResource::getUrl('edit', ['record' => $audit]);
        } catch (\Throwable) {
            return '#';
        }
    }

    // ====================================================================
    // WAREHOUSE tab
    // ====================================================================

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getWarehouseTiles(): array
    {
        $pendingFak = KitAuditItem::query()->pendingWarehouseReplacement()->count();
        $padsExpiring = $this->countConsumablesExpiringRange('pads', 30);
        $batteriesExpiring = $this->countConsumablesExpiringRange('battery', 30);
        $padsExpired = AedConsumable::query()
            ->current()
            ->where('kind', 'pads')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString())
            ->count();
        $aedToBill = AedAudit::query()->pendingBilling()->count();

        return [
            ['label' => 'Pending FAK items', 'value' => $pendingFak, 'sub' => $pendingFak > 0 ? 'awaiting dispatch' : 'queue clear', 'icon' => Heroicon::OutlinedTruck],
            ['label' => 'Pads expiring', 'value' => $padsExpiring, 'sub' => 'within 30 days', 'icon' => Heroicon::OutlinedBoltSlash],
            ['label' => 'Batteries expiring', 'value' => $batteriesExpiring, 'sub' => 'within 30 days', 'icon' => Heroicon::OutlinedBattery50],
            ['label' => 'AED pads expired', 'value' => $padsExpired, 'sub' => $padsExpired > 0 ? 'urgent — replace now' : 'all current', 'icon' => Heroicon::OutlinedExclamationTriangle],
            ['label' => 'AEDs to bill', 'value' => $aedToBill, 'sub' => $aedToBill > 0 ? 'tested — awaiting billing' : 'all billed', 'icon' => Heroicon::OutlinedBanknotes],
        ];
    }

    /**
     * @return Collection<int, AedAudit>
     */
    public function getWarehouseBillingQueue(): Collection
    {
        return AedAudit::query()
            ->pendingBilling()
            ->with(['device:id,serial,customer_location_id', 'device.customerLocation:id,name', 'auditor:id,name'])
            ->orderByDesc('audit_date')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, KitAuditItem>
     */
    public function getWarehouseFakQueue(): Collection
    {
        return KitAuditItem::query()
            ->pendingWarehouseReplacement()
            ->with(['audit.kitInstance.kitType:id,name', 'audit.kitInstance.customerLocation:id,name'])
            ->orderBy('id')
            ->limit(8)
            ->get();
    }

    /**
     * @return Collection<int, AedConsumable>
     */
    public function getWarehouseAedExpiring(): Collection
    {
        return AedConsumable::query()
            ->current()
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(60)->toDateString())
            ->with(['device:id,serial,manufacturer,model,customer_location_id', 'device.customerLocation:id,name'])
            ->orderBy('expiry_date')
            ->limit(8)
            ->get();
    }

    // ====================================================================
    // Helpers
    // ====================================================================

    protected function countConsumablesExpiring(string $kind, int $days): int
    {
        return AedConsumable::query()
            ->current()
            ->where('kind', $kind)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString())
            ->count();
    }

    protected function countConsumablesExpiringRange(string $kind, int $days): int
    {
        return AedConsumable::query()
            ->current()
            ->where('kind', $kind)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString())
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->count();
    }

    protected function countAedDevicesOverdue(): int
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

    protected function countAedAuditsDueWithin(int $days): int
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

    /**
     * Filter tiles by their 'permission' key and resolve any closure values.
     *
     * @param  array<int, array<string, mixed>>  $tiles
     * @return array<int, array<string, mixed>>
     */
    private function filterByPermission(array $tiles): array
    {
        $user = Auth::user();

        $allowed = array_values(array_filter($tiles, function (array $tile) use ($user): bool {
            $permission = $tile['permission'] ?? null;

            if ($permission === null) {
                return true;
            }

            return $user?->can($permission) ?? false;
        }));

        return array_map(function (array $tile): array {
            if (isset($tile['value']) && $tile['value'] instanceof \Closure) {
                $tile['value'] = ($tile['value'])();
            }

            return $tile;
        }, $allowed);
    }

    private static function safeUrl(string $resource): string
    {
        try {
            return $resource::getUrl('index');
        } catch (\Throwable) {
            return '#';
        }
    }

    private static function safePageUrl(string $page): string
    {
        try {
            return $page::getUrl();
        } catch (\Throwable) {
            return '#';
        }
    }
}
