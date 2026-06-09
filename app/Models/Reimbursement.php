<?php

namespace App\Models;

use App\Enums\ReimbursementStatus;
use App\Models\Concerns\OwnedByUser;
use Database\Factories\ReimbursementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Reimbursement extends Model implements AuditableContract
{
    /** @use HasFactory<ReimbursementFactory> */
    use Auditable, HasFactory, SoftDeletes;

    use OwnedByUser;

    protected $fillable = [
        'user_id',
        'department_snapshot',
        'expense_date',
        'amount',
        'reason',
        'receipt_path',
        'status',
        'manager_approved_by',
        'manager_approved_at',
        'accounts_notified_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'decimal:2',
            'status' => ReimbursementStatus::class,
            'manager_approved_at' => 'datetime',
            'accounts_notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_approved_by');
    }
}
