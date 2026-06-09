<?php

namespace App\Models;

use Database\Factories\AedAuditConsumableSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AedAuditConsumableSnapshot extends Model
{
    /** @use HasFactory<AedAuditConsumableSnapshotFactory> */
    use HasFactory;

    protected $table = 'aed_audit_consumable_snapshots';

    protected $fillable = [
        'aed_audit_id',
        'aed_consumable_id',
    ];

    public function audit(): BelongsTo
    {
        return $this->belongsTo(AedAudit::class, 'aed_audit_id');
    }

    public function consumable(): BelongsTo
    {
        return $this->belongsTo(AedConsumable::class, 'aed_consumable_id');
    }
}
