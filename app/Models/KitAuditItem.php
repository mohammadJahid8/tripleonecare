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
        'warehouse_qty',
        'action',
        'photo',
        'fulfilled_at',
    ];

    protected function casts(): array
    {
        return [
            'required_qty' => 'integer',
            'qty_found' => 'integer',
            'warehouse_qty' => 'integer',
            'fulfilled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A warehouse amount sends the item to the warehouse queue. We only force
        // the action when warehouse_qty is set, otherwise we respect an explicitly
        // provided action (legacy import / replaced-on-site) and default to OK.
        static::saving(function (self $item): void {
            // The quantity columns are NOT NULL in the schema, but the form leaves
            // "Order"/"Warehouse" blank (null) on items the auditor didn't touch.
            // Coerce blanks to 0 so saving never trips a NOT NULL violation.
            $item->required_qty = (int) ($item->required_qty ?? 0);
            $item->qty_found = (int) ($item->qty_found ?? 0);
            $item->warehouse_qty = (int) ($item->warehouse_qty ?? 0);

            if ($item->warehouse_qty > 0) {
                $item->action = 'requires_warehouse_replacement';
            } elseif (blank($item->action)) {
                $item->action = 'ok';
            }
        });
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
