<?php

namespace App\Models;

use App\Enums\AllowanceSubmissionStatus;
use App\Models\Concerns\OwnedByUser;
use Database\Factories\AllowanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Allowance extends Model implements AuditableContract
{
    /** @use HasFactory<AllowanceFactory> */
    use Auditable, HasFactory, OwnedByUser, SoftDeletes;

    protected $fillable = [
        'user_id',
        'period_start',
        'period_end',
        'status',
        'submitted_at',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'status' => AllowanceSubmissionStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(AllowanceRow::class);
    }

    public function getTotalAttribute(): float
    {
        return (float) ($this->rows()->sum('amount') + $this->rows()->sum('accommodation_amount'));
    }
}
