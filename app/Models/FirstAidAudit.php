<?php

namespace App\Models;

use Database\Factories\FirstAidAuditFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class FirstAidAudit extends Model implements AuditableContract
{
    /** @use HasFactory<FirstAidAuditFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'contact_id',
        'customer_location_id',
        'kit_type_id',
        'auditor_id',
        'audited_at',
        'time_started',
        'time_finished',
        'audit_frequency_months',
        'items',
        'photos',
        'notes',
        'next_audit_due',
    ];

    protected function casts(): array
    {
        return [
            'audited_at' => 'date',
            'next_audit_due' => 'date',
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

    public function kitType(): BelongsTo
    {
        return $this->belongsTo(KitType::class);
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id');
    }
}
