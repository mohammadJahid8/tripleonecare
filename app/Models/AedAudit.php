<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AedAuditFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AedAudit extends Model implements AuditableContract
{
    /** @use HasFactory<AedAuditFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'aed_device_id',
        'auditor_user_id',
        'audit_date',
        'next_audit_date',
        'joules_test_result',
        'notes',
        'photos',
    ];

    protected function casts(): array
    {
        return [
            'audit_date' => 'date',
            'next_audit_date' => 'date',
            'photos' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $audit): void {
            if ($audit->next_audit_date !== null) {
                return;
            }

            if ($audit->audit_date === null) {
                return;
            }

            $auditDate = $audit->audit_date instanceof CarbonInterface
                ? $audit->audit_date
                : Carbon::parse($audit->audit_date);

            $audit->next_audit_date = $auditDate->copy()->addYear();
        });
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AedDevice::class, 'aed_device_id');
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_user_id');
    }

    public function consumablesAtTimeOfAudit(): BelongsToMany
    {
        return $this->belongsToMany(
            AedConsumable::class,
            'aed_audit_consumable_snapshots',
            'aed_audit_id',
            'aed_consumable_id',
        )->withTimestamps();
    }
}
