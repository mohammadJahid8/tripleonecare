<?php

namespace App\Filament\Hr\Widgets;

use App\Authorization\CanonicalRoles;
use App\Models\CandidateHr;
use App\Models\CandidatePositionHr;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RecruitmentStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole([
            CanonicalRoles::SUPER_ADMIN,
            CanonicalRoles::MANAGEMENT,
            CanonicalRoles::NSO_ADMIN,
            'quality_assurance',
        ]) ?? false;
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Open roles', CandidatePositionHr::query()->where('is_active', true)->count())
                ->description('Active positions')
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('warning'),
            Stat::make('Active candidates', CandidateHr::query()->where('stage', '!=', 'hired')->count())
                ->description('Across all stages')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Offers pending', CandidateHr::query()->where('stage', 'letter_of_offer')->count())
                ->description('Awaiting response')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('info'),
            Stat::make('Hired', CandidateHr::query()->where('stage', 'hired')->count())
                ->description('All time')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('primary'),
        ];
    }
}
