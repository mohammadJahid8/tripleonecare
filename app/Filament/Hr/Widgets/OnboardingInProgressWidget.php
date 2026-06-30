<?php

namespace App\Filament\Hr\Widgets;

use App\Authorization\CanonicalRoles;
use App\Enums\OnboardingStatus;
use App\Enums\UserType;
use App\Models\OnboardingStepHr;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class OnboardingInProgressWidget extends TableWidget
{
    protected static ?int $sort = 3;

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

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Onboarding in progress';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                User::query()
                    ->where('user_type', UserType::Candidate)
                    ->where('onboarding_status', OnboardingStatus::Pending)
                    ->with(['candidate.position'])
                    ->latest()
            )
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('No candidates onboarding')
            ->columns([
                TextColumn::make('name')
                    ->label('New hire')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('candidate.position.name')
                    ->label('Role')
                    ->placeholder('—'),
                TextColumn::make('progress')
                    ->label('Progress')
                    ->state(fn (User $record): string => self::progressFor($record)),
                TextColumn::make('created_at')
                    ->label('Started')
                    ->since()
                    ->sortable(),
            ]);
    }

    private static function progressFor(User $user): string
    {
        $candidate = $user->candidate;

        if ($candidate === null) {
            return '—';
        }

        $total = OnboardingStepHr::query()->where('is_active', true)->count();

        if ($total === 0) {
            return '0%';
        }

        $completed = $candidate->onboardingProgress()->where('status', 'completed')->count();

        return round(($completed / $total) * 100).'%';
    }
}
