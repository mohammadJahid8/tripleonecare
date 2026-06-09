<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CandidateHr extends Model implements AuditableContract
{
    use Auditable;

    protected $table = 'hr_candidates';

    protected $fillable = [
        'name', 'email', 'phone', 'location',
        'candidate_type_id', 'candidate_position_id', 'candidate_source_id',
        'stage', 'board_position', 'rating', 'salary_expectation', 'experience',
        'tags', 'assigned_to', 'department_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'rating' => 'decimal:1',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(CandidateTypeHr::class, 'candidate_type_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(CandidatePositionHr::class, 'candidate_position_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(CandidateSourceHr::class, 'candidate_source_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CandidateDocumentHr::class, 'candidate_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(CandidateOnboardingProgressHr::class, 'candidate_id');
    }

    public function onboardingProgress(): HasMany
    {
        return $this->hasMany(CandidateOnboardingProgressHr::class, 'candidate_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MessageHr::class, 'candidate_id');
    }

    public function policyAcknowledgements(): HasMany
    {
        return $this->hasMany(PolicyAcknowledgementHr::class, 'candidate_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class, 'candidate_id');
    }
}
