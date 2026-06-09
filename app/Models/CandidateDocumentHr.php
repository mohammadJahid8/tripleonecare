<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateDocumentHr extends Model
{
    public const CATEGORIES = [
        'compliance' => 'Compliance',
        'training' => 'Training',
        'id_verification' => 'ID Verification',
        'certification' => 'Certifications',
    ];

    protected $table = 'hr_candidate_documents';

    protected $fillable = [
        'candidate_id', 'type', 'category', 'name', 'file_path',
        'status', 'reviewed_by', 'reviewed_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'expires_at' => 'date',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(CandidateHr::class, 'candidate_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
