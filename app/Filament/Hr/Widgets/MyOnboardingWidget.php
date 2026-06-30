<?php

namespace App\Filament\Hr\Widgets;

use App\Authorization\CanonicalRoles;
use App\Models\OnboardingStepHr;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;

/**
 * A trainer's own onboarding checklist. Shown on the candidate-portal dashboard
 * in place of the org-wide recruitment widgets, so a trainer sees only their own
 * onboarding progress.
 */
class MyOnboardingWidget extends TableWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'My onboarding';

    private ?Collection $progress = null;

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(CanonicalRoles::TRAINER) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(OnboardingStepHr::query()->where('is_active', true)->orderBy('sort_order'))
            ->paginated(false)
            ->emptyStateHeading('No onboarding steps assigned')
            ->columns([
                TextColumn::make('name')
                    ->label('Step')
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (OnboardingStepHr $record): string => $this->statusFor($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Completed' => 'success',
                        'Overdue' => 'danger',
                        'In progress' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('due')
                    ->label('Due')
                    ->state(fn (OnboardingStepHr $record): ?string => $this->progressMap()->get($record->id)?->due_date?->format('d M Y'))
                    ->placeholder('—'),
            ]);
    }

    private function progressMap(): Collection
    {
        if ($this->progress === null) {
            $candidate = auth()->user()?->candidate;
            $this->progress = $candidate
                ? $candidate->onboardingProgress->keyBy('onboarding_step_id')
                : collect();
        }

        return $this->progress;
    }

    private function statusFor(OnboardingStepHr $step): string
    {
        $entry = $this->progressMap()->get($step->id);

        if ($entry === null) {
            return 'Not started';
        }

        if ($entry->status === 'completed') {
            return 'Completed';
        }

        if ($entry->due_date && $entry->due_date->isPast()) {
            return 'Overdue';
        }

        return $entry->status === 'in_progress' ? 'In progress' : 'Not started';
    }
}
