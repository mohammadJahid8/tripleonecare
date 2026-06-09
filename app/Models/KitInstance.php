<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRegion;
use Database\Factories\KitInstanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class KitInstance extends Model implements AuditableContract
{
    /** @use HasFactory<KitInstanceFactory> */
    use Auditable, BelongsToRegion, HasFactory, SoftDeletes;

    protected $fillable = [
        'kit_type_id',
        'name',
        'customer_location_id',
        'region_id',
        'serial',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $instance): void {
            if ($instance->region_id !== null) {
                return;
            }

            if ($instance->customer_location_id === null) {
                return;
            }

            $location = CustomerLocation::query()->withoutGlobalScopes()->find($instance->customer_location_id);
            if ($location !== null) {
                $instance->region_id = $location->region_id;
            }
        });
    }

    public function kitType(): BelongsTo
    {
        return $this->belongsTo(KitType::class);
    }

    public function customerLocation(): BelongsTo
    {
        return $this->belongsTo(CustomerLocation::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function kitAudits(): HasMany
    {
        return $this->hasMany(KitAudit::class);
    }
}
