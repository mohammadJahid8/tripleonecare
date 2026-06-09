<?php

namespace App\Models;

use App\Enums\CrmActivityType;
use Database\Factories\CrmActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CrmActivity extends Model implements AuditableContract
{
    /** @use HasFactory<CrmActivityFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'subject_type',
        'subject_id',
        'user_id',
        'title',
        'body',
        'occurred_at',
    ];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'type' => CrmActivityType::class,
            'occurred_at' => 'datetime',
        ];
    }
}
