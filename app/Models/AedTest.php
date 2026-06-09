<?php

namespace App\Models;

use App\Enums\AedTestResult;
use Database\Factories\AedTestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AedTest extends Model implements AuditableContract
{
    /** @use HasFactory<AedTestFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'contact_id',
        'customer_location_id',
        'tested_by',
        'tested_at',
        'aed_serial',
        'result',
        'items',
        'photos',
        'notes',
        'next_test_due',
    ];

    protected function casts(): array
    {
        return [
            'tested_at' => 'date',
            'next_test_due' => 'date',
            'result' => AedTestResult::class,
            'items' => 'array',
            'photos' => 'array',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(CustomerLocation::class, 'customer_location_id');
    }

    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by');
    }

    /**
     * @return array<int, array{key:string,label:string}>
     */
    public static function defaultItems(): array
    {
        return [
            ['key' => 'unit_present', 'label' => 'AED unit present and accessible'],
            ['key' => 'battery_ok', 'label' => 'Battery indicator OK'],
            ['key' => 'pads_in_date', 'label' => 'Pads in date'],
            ['key' => 'pads_sealed', 'label' => 'Pads sealed and undamaged'],
            ['key' => 'self_test', 'label' => 'Self-test passed'],
            ['key' => 'cabinet_clean', 'label' => 'Cabinet/case clean and undamaged'],
            ['key' => 'signage', 'label' => 'AED signage visible'],
        ];
    }
}
