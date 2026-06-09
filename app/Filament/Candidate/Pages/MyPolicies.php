<?php

namespace App\Filament\Candidate\Pages;

use App\Models\PolicyAcknowledgementHr;
use App\Models\PolicyHr;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class MyPolicies extends Page
{
    protected string $view = 'filament.candidate.pages.my-policies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $title = 'Company Policies';

    protected static ?string $navigationLabel = 'Policies';

    protected static ?int $navigationSort = 20;

    public function getPolicies(): Collection
    {
        $candidate = auth()->user()?->candidate;

        if (! $candidate) {
            return collect();
        }

        $ack = $candidate->policyAcknowledgements()
            ->get()
            ->keyBy('policy_id');

        return PolicyHr::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (PolicyHr $p) use ($ack): array {
                $a = $ack->get($p->id);

                return [
                    'policy' => $p,
                    'acknowledged_at' => $a?->acknowledged_at,
                ];
            });
    }

    public function acknowledge(int $policyId): void
    {
        $candidate = auth()->user()?->candidate;
        abort_unless($candidate, 403);

        abort_unless(
            PolicyHr::where('id', $policyId)->where('is_active', true)->exists(),
            404
        );

        PolicyAcknowledgementHr::firstOrCreate(
            ['candidate_id' => $candidate->id, 'policy_id' => $policyId],
            ['acknowledged_at' => now()],
        );

        Notification::make()
            ->title('Policy acknowledged')
            ->success()
            ->send();
    }
}
