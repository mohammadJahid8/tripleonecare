<?php

namespace App\Filament\Candidate\Pages;

use App\Models\CandidateHr;
use App\Models\OnboardingStepHr;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class CandidateDashboard extends Page
{
    protected string $view = 'filament.candidate.pages.candidate-dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $title = 'Onboarding';

    protected static ?int $navigationSort = -100;

    protected static string|\UnitEnum|null $navigationGroup = null;

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    public function getCandidate(): ?CandidateHr
    {
        return auth()->user()?->candidate;
    }

    public function getSteps(): Collection
    {
        $candidate = $this->getCandidate();

        if (! $candidate) {
            return collect();
        }

        $progress = $candidate->onboardingProgress()
            ->get()
            ->keyBy('onboarding_step_id');

        return OnboardingStepHr::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (OnboardingStepHr $step) use ($progress): array {
                $p = $progress->get($step->id);
                $status = $p?->status ?? 'not_started';
                $due = $p?->due_date;
                $isOverdue = $due && $due->isPast() && $status !== 'completed';

                return [
                    'step' => $step,
                    'status' => $isOverdue ? 'overdue' : $status,
                    'completed_at' => $p?->completed_at,
                    'due_date' => $due,
                    'notes' => $p?->notes,
                ];
            });
    }

    public function getCompletionPercent(): int
    {
        $steps = $this->getSteps();

        if ($steps->isEmpty()) {
            return 0;
        }

        $completed = $steps->filter(fn (array $s): bool => $s['status'] === 'completed')->count();

        return (int) round(($completed / $steps->count()) * 100);
    }

    public function getNextStep(): ?array
    {
        return $this->getSteps()
            ->first(fn (array $s): bool => $s['status'] !== 'completed');
    }

    public function getAssignedContact(): ?User
    {
        return $this->getCandidate()?->assignedUser;
    }
}
