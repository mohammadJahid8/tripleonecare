<?php

namespace App\Models;

use App\Authorization\CanonicalRoles;
use App\Enums\PayGroup;
use App\Enums\TimesheetStatus;
use Database\Factories\TimesheetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Timesheet extends Model implements AuditableContract
{
    /** @use HasFactory<TimesheetFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'pay_group',
        'employee_code',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_comment',
    ];

    protected function casts(): array
    {
        return [
            'status' => TimesheetStatus::class,
            'pay_group' => PayGroup::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        // Bypass the region scope: a timesheet's submitter must always resolve for
        // anyone permitted to see the timesheet, regardless of the viewer's region.
        return $this->belongsTo(User::class)->withoutGlobalScope('belongsToRegion');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withoutGlobalScope('belongsToRegion');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TimesheetEntry::class);
    }

    public function isDraft(): bool
    {
        return $this->status === TimesheetStatus::Draft;
    }

    public function isSubmitted(): bool
    {
        return $this->status === TimesheetStatus::Submitted;
    }

    /**
     * A timesheet may be reviewed (approved/rejected) by a site admin or by the
     * submitter's direct manager. The manager lookup bypasses the region scope
     * so a manager always reaches their own direct reports.
     */
    public function isReviewableBy(User $user): bool
    {
        if ($user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT])) {
            return true;
        }

        $managerId = User::withoutGlobalScope('belongsToRegion')
            ->whereKey($this->user_id)
            ->value('direct_manager_id');

        return $managerId !== null && (int) $managerId === (int) $user->getKey();
    }
}
