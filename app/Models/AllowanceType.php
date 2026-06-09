<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AllowanceType extends Model implements AuditableContract
{
    use Auditable;

    protected $fillable = [
        'name',
        'slug',
        'calculation',
        'default_amount',
        'uses_mileage',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'uses_mileage' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
