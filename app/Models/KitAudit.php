<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\KitAuditFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class KitAudit extends Model implements AuditableContract
{
    /** @use HasFactory<KitAuditFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'kit_instance_id',
        'auditor_user_id',
        'audit_date',
        'next_audit_date',
        'audit_frequency_months',
        'time_start',
        'time_finish',
        'notes',
        'photos',
    ];

    protected function casts(): array
    {
        return [
            'audit_date' => 'date',
            'next_audit_date' => 'date',
            'audit_frequency_months' => 'integer',
            'photos' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $audit): void {
            if ($audit->audit_date === null) {
                return;
            }

            $auditDate = $audit->audit_date instanceof CarbonInterface
                ? $audit->audit_date
                : Carbon::parse($audit->audit_date);

            // The selected audit frequency drives the next audit date (e.g. a
            // 13 Jun + 3 months = 13 Sep). Falls back to one year when not set.
            if ($audit->audit_frequency_months) {
                $audit->next_audit_date = $auditDate->copy()->addMonths((int) $audit->audit_frequency_months);

                return;
            }

            if ($audit->next_audit_date === null) {
                $audit->next_audit_date = $auditDate->copy()->addYear();
            }
        });
    }

    public function kitInstance(): BelongsTo
    {
        return $this->belongsTo(KitInstance::class);
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitAuditItem::class);
    }
}
