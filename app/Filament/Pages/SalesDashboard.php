<?php

namespace App\Filament\Pages;

use App\Authorization\CanonicalPermissions;
use App\Authorization\CanonicalRoles;
use App\Enums\DealStatus;
use App\Filament\Concerns\HasShieldVisibility;
use App\Filament\Resources\Deals\DealResource;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\Deal;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SalesDashboard extends Page
{
    use HasShieldVisibility;

    protected string $view = 'filament.pages.sales-dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Sales Dashboard';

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
        return Auth::user()?->can(CanonicalPermissions::VIEW_CRM) ?? false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTiles(): array
    {
        $base = $this->scopedDealQuery();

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
            [
                'label' => 'Open deals',
                'value' => $openCount,
                'sub' => 'in pipeline',
                'icon' => Heroicon::OutlinedBriefcase,
            ],
            [
                'label' => 'Won this month',
                'value' => $wonThisMonth,
                'sub' => now()->format('F Y'),
                'icon' => Heroicon::OutlinedCheckCircle,
            ],
            [
                'label' => 'Lost this month',
                'value' => $lostThisMonth,
                'sub' => now()->format('F Y'),
                'icon' => Heroicon::OutlinedXCircle,
            ],
            [
                'label' => 'Pipeline value',
                'value' => 'NZ$'.number_format($pipelineValue, 0),
                'sub' => 'estimated open NZD',
                'icon' => Heroicon::OutlinedCurrencyDollar,
            ],
        ];
    }

    /**
     * @return Collection<int, Deal>
     */
    public function getMyDeals(): Collection
    {
        $userId = Auth::id();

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
    public function getRecentActivity(): Collection
    {
        $query = CrmActivity::query()->with(['user:id,name', 'subject']);
        $user = Auth::user();

        if ($user instanceof User
            && $user->hasRole(CanonicalRoles::OFFICE_ADMIN)
            && ! $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT])
        ) {
            $contactIds = Contact::query()->where('owner_id', $user->id)->pluck('id');
            $dealIds = Deal::query()->where('owner_id', $user->id)->pluck('id');

            $query->where(function (Builder $q) use ($user, $contactIds, $dealIds): void {
                $q->where('user_id', $user->id)
                    ->orWhere(function (Builder $q2) use ($contactIds): void {
                        $q2->where('subject_type', Contact::class)->whereIn('subject_id', $contactIds);
                    })
                    ->orWhere(function (Builder $q2) use ($dealIds): void {
                        $q2->where('subject_type', Deal::class)->whereIn('subject_id', $dealIds);
                    });
            });
        }

        return $query->orderByDesc('occurred_at')->limit(10)->get();
    }

    public function getDealUrl(Deal $deal): string
    {
        try {
            return DealResource::getUrl('edit', ['record' => $deal]);
        } catch (\Throwable) {
            return '#';
        }
    }

    private function scopedDealQuery(): Builder
    {
        $query = Deal::query();
        $user = Auth::user();

        if ($user instanceof User
            && $user->hasRole(CanonicalRoles::OFFICE_ADMIN)
            && ! $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT])
        ) {
            $query->where('owner_id', $user->id);
        }

        return $query;
    }
}
