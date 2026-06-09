<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateOnboardingProgressHr extends Model
{
    protected $table = 'hr_candidate_onboarding_progress';

    protected $fillable = [
        'candidate_id', 'onboarding_step_id', 'status',
        'due_date', 'completed_at', 'completed_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CandidateHr::class, 'candidate_id');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(OnboardingStepHr::class, 'onboarding_step_id');
    }

    public function onboardingStep(): BelongsTo
    {
        return $this->belongsTo(OnboardingStepHr::class, 'onboarding_step_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function completedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->status === 'completed') {
            return 'completed';
        }
        if ($this->due_date && $this->due_date->isPast()) {
            return 'overdue';
        }

        return $this->status ?? 'pending';
    }
}
