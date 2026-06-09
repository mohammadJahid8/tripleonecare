<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolicyAcknowledgementHr extends Model
{
    protected $table = 'hr_policy_acknowledgements';

    protected $fillable = ['policy_id', 'candidate_id', 'acknowledged_at', 'ip_address'];

    protected function casts(): array
    {
        return [
            'acknowledged_at' => 'datetime',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PolicyHr::class, 'policy_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CandidateHr::class, 'candidate_id');
    }
}
