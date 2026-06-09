<?php

namespace App\Models;

use App\Models\Concerns\OwnedByUser;
use Database\Factories\VehicleChecksheetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class VehicleChecksheet extends Model implements AuditableContract
{
    /** @use HasFactory<VehicleChecksheetFactory> */
    use Auditable, HasFactory, OwnedByUser, SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'user_id',
        'checked_at',
        'odometer_km',
        'items',
        'photos',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'date',
            'items' => 'array',
            'photos' => 'array',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Default checklist items applied when no client-provided structure is set.
     *
     * @return array<int, array{key:string,label:string}>
     */
    public static function defaultItems(): array
    {
        return [
            ['key' => 'tyres', 'label' => 'Tyres (pressure & wear)'],
            ['key' => 'lights', 'label' => 'All lights operational'],
            ['key' => 'wipers', 'label' => 'Wipers & washers'],
            ['key' => 'fluids', 'label' => 'Engine oil & coolant levels'],
            ['key' => 'horn', 'label' => 'Horn'],
            ['key' => 'seatbelts', 'label' => 'Seatbelts'],
            ['key' => 'first_aid', 'label' => 'First aid kit present'],
            ['key' => 'fire_ext', 'label' => 'Fire extinguisher present'],
            ['key' => 'rego_wof', 'label' => 'Registration & WOF current'],
            ['key' => 'cleanliness', 'label' => 'Vehicle cleanliness'],
        ];
    }
}
