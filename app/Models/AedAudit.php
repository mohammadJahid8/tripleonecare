<?php

namespace App\Models;

use App\Enums\DeviceStorage;
use App\Enums\PassFail;
use App\Enums\PresentNotVisible;
use App\Enums\YesNo;
use Carbon\CarbonInterface;
use Database\Factories\AedAuditFactory;
use Illuminate\Database\Eloquent\Builder;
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
        'completed_by_user_id',
        'audit_date',
        'next_audit_date',
        'joules_test_result',
        'notes',
        'photos',
        'qid_cost_centre_po',
        'manufacture_date',
        'mounting',
        'location_housed',
        'testing_location',
        'device_condition',
        'device_storage',
        'battery_lot_serial',
        'battery_expiry_date',
        'battery_expired_or_expiring',
        'pads_lot_no',
        'pads_expiry_date',
        'pads_expired_or_expiring',
        'additional_pads',
        'additional_pads_lot_no',
        'additional_pads_expiry_date',
        'additional_pads_expired_or_expiring',
        'monthly_checks',
        'signage',
        'overall_test_result',
        'status_indicator',
        'audible_alerts',
        'aed_kit_complete',
        'consumables_replaced',
        'next_test_due_label',
        'recorded_joules',
        'live_camera',
        'joules_photo',
        'battery_photo',
        'pads_photo',
        'aed_front_photo',
        'aed_back_photo',
        'billed_at',
    ];

    protected function casts(): array
    {
        return [
            'audit_date' => 'date',
            'next_audit_date' => 'date',
            'manufacture_date' => 'date',
            'battery_expiry_date' => 'date',
            'pads_expiry_date' => 'date',
            'additional_pads_expiry_date' => 'date',
            'billed_at' => 'datetime',
            'photos' => 'array',
            'device_condition' => PassFail::class,
            'device_storage' => DeviceStorage::class,
            'overall_test_result' => PassFail::class,
            'status_indicator' => PassFail::class,
            'audible_alerts' => PassFail::class,
            'signage' => PresentNotVisible::class,
            'next_test_due_label' => PresentNotVisible::class,
            'battery_expired_or_expiring' => YesNo::class,
            'pads_expired_or_expiring' => YesNo::class,
            'additional_pads' => YesNo::class,
            'additional_pads_expired_or_expiring' => YesNo::class,
            'monthly_checks' => YesNo::class,
            'aed_kit_complete' => YesNo::class,
            'consumables_replaced' => YesNo::class,
            'live_camera' => YesNo::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $audit): void {
            // Keep the legacy joules_test_result column (used by the table/PDF
            // colour logic) in sync with the new Overall Test Result field.
            if ($audit->overall_test_result instanceof PassFail) {
                $audit->joules_test_result = strtoupper($audit->overall_test_result->value);
            }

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

    /**
     * Audits not yet marked billed by the warehouse/accounts team.
     *
     * @param  Builder<AedAudit>  $query
     * @return Builder<AedAudit>
     */
    public function scopePendingBilling(Builder $query): Builder
    {
        return $query->whereNull('billed_at');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AedDevice::class, 'aed_device_id');
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_user_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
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
