<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @property-read int|null $cost_cents
 * @property-read int|null $value_cents
 * @property-read float|null $cost
 * @property-read float|null $value
 *
 * Note: $assigned_to is a legacy denormalized column. Source of truth for
 * current holder is the equipment_assignments table — use currentHolder().
 */
class Equipment extends Model implements AuditableContract
{
    /** @use HasFactory<EquipmentFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'serial_number',
        'cost_cents',
        'value_cents',
        'type',
        'status',
        'assigned_to',
        'location',
        'notes',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EquipmentAssignment::class);
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(EquipmentAssignment::class)->whereNull('returned_at');
    }

    public function isAssigned(): bool
    {
        return $this->currentAssignment()->exists();
    }

    public function currentHolder(): ?User
    {
        return $this->currentAssignment?->user;
    }

    protected function cost(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->cost_cents !== null ? $this->cost_cents / 100 : null,
            set: fn ($v) => ['cost_cents' => $v !== null ? (int) round((float) $v * 100) : null],
        );
    }

    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->value_cents !== null ? $this->value_cents / 100 : null,
            set: fn ($v) => ['value_cents' => $v !== null ? (int) round((float) $v * 100) : null],
        );
    }

    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
        ];
    }
}
