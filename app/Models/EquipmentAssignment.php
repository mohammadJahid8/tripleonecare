<?php

namespace App\Models;

use Database\Factories\EquipmentAssignmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class EquipmentAssignment extends Model implements AuditableContract
{
    /** @use HasFactory<EquipmentAssignmentFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'equipment_id',
        'user_id',
        'checked_out_at',
        'returned_at',
        'condition_on_checkout',
        'condition_on_return',
        'photos_checkout',
        'photos_return',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'checked_out_at' => 'datetime',
            'returned_at' => 'datetime',
            'photos_checkout' => 'array',
            'photos_return' => 'array',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('returned_at');
    }

    public function scopeHistorical(Builder $query): Builder
    {
        return $query->whereNotNull('returned_at');
    }
}
