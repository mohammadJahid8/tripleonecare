<?php

namespace App\Observers;

use App\Models\Pipeline;

class PipelineObserver
{
    public function saving(Pipeline $pipeline): void
    {
        if ($pipeline->is_default !== true) {
            return;
        }

        Pipeline::query()
            ->where('is_default', true)
            ->when($pipeline->exists, fn ($q) => $q->where('id', '!=', $pipeline->id))
            ->update(['is_default' => false]);
    }
}
