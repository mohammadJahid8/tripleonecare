<?php

namespace App\Models;

use Database\Factories\KitAuditItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class KitAuditItem extends Model implements AuditableContract
{
    /** @use HasFactory<KitAuditItemFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'kit_audit_id',
        'item_name',
        'required_qty',
        'qty_found',
        'action',
        'photo',
        'fulfilled_at',
    ];

    protected function casts(): array
    {
        return [
            'required_qty' => 'integer',
            'qty_found' => 'integer',
            'fulfilled_at' => 'datetime',
        ];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(KitAudit::class, 'kit_audit_id');
    }

    public function scopePendingWarehouseReplacement(Builder $query): Builder
    {
        return $query->where('action', 'requires_warehouse_replacement')->whereNull('fulfilled_at');
    }
}
