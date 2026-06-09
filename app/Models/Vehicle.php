<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Vehicle extends Model implements AuditableContract
{
    /** @use HasFactory<VehicleFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'registration',
        'make',
        'model',
        'year',
        'vin',
        'value',
        'rego_expiry',
        'wof_expiry',
        'status',
        'assigned_to',
        'region_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'value' => 'decimal:2',
            'rego_expiry' => 'date',
            'wof_expiry' => 'date',
        ];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function checksheets(): HasMany
    {
        return $this->hasMany(VehicleChecksheet::class);
    }

    public function costs(): HasMany
    {
        return $this->hasMany(VehicleCost::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->registration} — {$this->make} {$this->model}";
    }
}
