<?php

namespace App\Models;

use App\Enums\CostedTo;
use Database\Factories\TimesheetEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class TimesheetEntry extends Model implements AuditableContract
{
    /** @use HasFactory<TimesheetEntryFactory> */
    use Auditable, HasFactory;

    protected $fillable = [
        'timesheet_id',
        'work_date',
        'costed_to',
        'course_id',
        'region_id',
        'start_time',
        'end_time',
        'break_minutes',
        'worked_hours',
        'course_hours',
        'comments',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'costed_to' => CostedTo::class,
            'break_minutes' => 'integer',
            'worked_hours' => 'decimal:2',
            'course_hours' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $entry): void {
            $costedTo = $entry->costed_to instanceof CostedTo
                ? $entry->costed_to
                : CostedTo::tryFrom((string) $entry->costed_to);

            // Break time applies to Training and Events only; cleared for every other category.
            if ($costedTo !== CostedTo::Training && $costedTo !== CostedTo::Events) {
                $entry->break_minutes = null;
            }

            // Course selection only applies to Training.
            if ($costedTo !== CostedTo::Training) {
                $entry->course_id = null;
            }

            // Snapshot the course's standard hours so historical entries are not
            // changed if the course catalogue is later edited.
            $entry->course_hours = $entry->course_id !== null
                ? Course::query()->find($entry->course_id)?->standard_hours
                : null;

            // Worked hours are always recomputed server-side; never trust the client.
            $entry->worked_hours = self::computeWorkedHours(
                $entry->start_time,
                $entry->end_time,
                $entry->break_minutes,
            );
        });
    }

    public function timesheet(): BelongsTo
    {
        return $this->belongsTo(Timesheet::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /**
     * Worked hours = End − Start − Break, in decimal hours. Returns null when
     * either bound is missing; never returns a negative value.
     */
    public static function computeWorkedHours(?string $start, ?string $end, ?int $breakMinutes): ?float
    {
        $startMinutes = self::timeToMinutes($start);
        $endMinutes = self::timeToMinutes($end);

        if ($startMinutes === null || $endMinutes === null) {
            return null;
        }

        $worked = $endMinutes - $startMinutes - (int) $breakMinutes;

        return round(max(0, $worked) / 60, 2);
    }

    private static function timeToMinutes(?string $time): ?int
    {
        if ($time === null || $time === '') {
            return null;
        }

        $parts = explode(':', $time);

        if (count($parts) < 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            return null;
        }

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }
}
