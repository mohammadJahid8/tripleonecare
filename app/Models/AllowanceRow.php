<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllowanceRow extends Model
{
    protected $fillable = [
        'allowance_id',
        'allowance_type_id',
        'row_date',
        'amount',
        'accommodation_amount',
        'start_address',
        'end_address',
        'mileage_km',
        'travel_time',
        'start_time',
        'end_time',
        'total_minutes',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'row_date' => 'date',
            'amount' => 'decimal:2',
            'accommodation_amount' => 'decimal:2',
            'mileage_km' => 'decimal:1',
        ];
    }

    public function allowance(): BelongsTo
    {
        return $this->belongsTo(Allowance::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AllowanceType::class, 'allowance_type_id');
    }
}
