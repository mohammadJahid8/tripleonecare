<?php

namespace App\Filament\Widgets;

use App\Authorization\CanonicalRoles;
use App\Enums\DealStatus;
use App\Filament\Concerns\HasShieldVisibility;
use App\Models\Deal;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class DealsPipelineWidget extends StatsOverviewWidget
{
    use HasShieldVisibility;

    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $base = $this->scopedQuery();

        $openCount = (clone $base)->where('status', DealStatus::Open->value)->count();
        $wonThisMonth = (clone $base)
            ->where('status', DealStatus::Won->value)
            ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
        $lostThisMonth = (clone $base)
            ->where('status', DealStatus::Lost->value)
            ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
        $pipelineValue = (clone $base)
            ->where('status', DealStatus::Open->value)
            ->sum('value');

        return [
            Stat::make('Open deals', $openCount)
                ->description('In pipeline')
                ->color('primary'),
            Stat::make('Won this month', $wonThisMonth)
                ->description(now()->format('F Y'))
                ->color('success'),
            Stat::make('Lost this month', $lostThisMonth)
                ->description(now()->format('F Y'))
                ->color('danger'),
            Stat::make('Pipeline value', 'NZ$'.number_format((float) $pipelineValue, 2))
                ->description('Estimated open NZD')
                ->color('warning'),
        ];
    }

    private function scopedQuery(): Builder
    {
        $query = Deal::query();
        $user = auth()->user();

        if ($user instanceof User
            && $user->hasRole(CanonicalRoles::OFFICE_ADMIN)
            && ! $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT])
        ) {
            $query->where('owner_id', $user->id);
        }

        return $query;
    }
}
