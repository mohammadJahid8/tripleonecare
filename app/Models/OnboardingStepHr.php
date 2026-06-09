<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnboardingStepHr extends Model
{
    protected $table = 'hr_onboarding_steps';

    protected $fillable = [
        'name', 'description', 'sort_order', 'category',
        'applies_to', 'responsible_role', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function progress(): HasMany
    {
        return $this->hasMany(CandidateOnboardingProgressHr::class, 'onboarding_step_id');
    }
}
