<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class VehicleCost extends Model implements AuditableContract
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'kind',
        'cost',
        'incurred_on',
        'notes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'incurred_on' => 'date',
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
}
