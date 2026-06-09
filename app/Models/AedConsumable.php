<?php

namespace App\Models;

use Database\Factories\AedConsumableFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AedConsumable extends Model implements AuditableContract
{
    /** @use HasFactory<AedConsumableFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'aed_device_id',
        'kind',
        'serial',
        'purchase_date',
        'tidy_sale_number',
        'expiry_date',
        'replaced_at',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'expiry_date' => 'date',
            'replaced_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AedDevice::class, 'aed_device_id');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('replaced_at');
    }
}
