<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRegion;
use Database\Factories\AedDeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AedDevice extends Model implements AuditableContract
{
    /** @use HasFactory<AedDeviceFactory> */
    use Auditable, BelongsToRegion, HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_location_id',
        'manufacturer',
        'model',
        'serial',
        'manufactured_year',
        'tidy_sale_number',
        'purchase_date',
        'notes',
        'region_id',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'manufactured_year' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $device): void {
            if ($device->region_id !== null) {
                return;
            }

            if ($device->customer_location_id === null) {
                return;
            }

            $location = CustomerLocation::query()->withoutGlobalScopes()->find($device->customer_location_id);
            if ($location !== null) {
                $device->region_id = $location->region_id;
            }
        });
    }

    public function customerLocation(): BelongsTo
    {
        return $this->belongsTo(CustomerLocation::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function consumables(): HasMany
    {
        return $this->hasMany(AedConsumable::class);
    }

    public function aedAudits(): HasMany
    {
        return $this->hasMany(AedAudit::class);
    }
}
