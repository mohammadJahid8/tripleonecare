<?php

namespace App\Filament\Pages\Warehouse;

use App\Authorization\CanonicalPermissions;
use App\Filament\Concerns\HasShieldVisibility;
use App\Models\AedConsumable;
use App\Models\KitAuditItem;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class WarehouseDashboard extends Page
{
    use HasShieldVisibility;

    protected string $view = 'filament.pages.warehouse.warehouse-dashboard';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Warehouse Dashboard';

    protected static ?string $navigationLabel = 'Warehouse Dashboard';

    public function getHeading(): string
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [];
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        if ($user === null) {
            return false;
        }

        return $user->can(CanonicalPermissions::MANAGE_FAK)
            || $user->can(CanonicalPermissions::MANAGE_AED);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTiles(): array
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
            [
                'label' => 'Pending FAK items',
                'value' => $pendingFak,
                'sub' => $pendingFak > 0 ? 'awaiting dispatch' : 'queue clear',
                'icon' => Heroicon::OutlinedTruck,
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
                'label' => 'AED pads expired',
                'value' => $padsExpired,
                'sub' => $padsExpired > 0 ? 'urgent — replace now' : 'all current',
                'icon' => Heroicon::OutlinedExclamationTriangle,
            ],
        ];
    }

    /**
     * @return Collection<int, KitAuditItem>
     */
    public function getFakQueue(): Collection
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
    public function getAedExpiring(): Collection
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
