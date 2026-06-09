<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageHr extends Model
{
    protected $table = 'hr_messages';

    protected $fillable = [
        'candidate_id', 'sender_id', 'is_from_candidate', 'body', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_from_candidate' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CandidateHr::class, 'candidate_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
