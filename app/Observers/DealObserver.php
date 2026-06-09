<?php

namespace App\Observers;

use App\Enums\DealStatus;
use App\Models\Deal;
use App\Models\PipelineStage;

class DealObserver
{
    public function saving(Deal $deal): void
    {
        if ($deal->stage_id === null) {
            return;
        }

        $stage = $deal->stage_id === $deal->getOriginal('stage_id') && $deal->relationLoaded('stage')
            ? $deal->stage
            : PipelineStage::query()->find($deal->stage_id);

        if ($stage === null) {
            return;
        }

        $deal->status = match (true) {
            $stage->is_won => DealStatus::Won,
            $stage->is_lost => DealStatus::Lost,
            default => DealStatus::Open,
        };
    }
}
