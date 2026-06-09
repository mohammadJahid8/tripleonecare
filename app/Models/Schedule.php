<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRegion;
use Database\Factories\ScheduleFactory;
use Guava\Calendar\Contracts\Eventable;
use Guava\Calendar\ValueObjects\CalendarEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Schedule extends Model implements AuditableContract, Eventable
{
    /** @use HasFactory<ScheduleFactory> */
    use Auditable, BelongsToRegion, HasFactory;

    protected $fillable = [
        'title',
        'instructor_id',
        'region_id',
        'starts_at',
        'ends_at',
        'location',
        'notes',
        'cross_region_override',
        'published_at',
    ];

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function isCrossRegion(): bool
    {
        return $this->instructor !== null
            && $this->instructor->region_id !== null
            && $this->instructor->region_id !== $this->region_id;
    }

    public function scopeConflicting(Builder $query, int $instructorId, string $startsAt, string $endsAt, ?int $excludeId = null): Builder
    {
        return $query
            ->where('instructor_id', $instructorId)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($excludeId, fn (Builder $q, int $id) => $q->where('id', '!=', $id));
    }

    public function toCalendarEvent(): CalendarEvent
    {
        $color = $this->region?->color ?? '#2A2769';
        $title = $this->title.' — '.($this->instructor?->name ?? 'Unassigned');

        return CalendarEvent::make($this)
            ->title($title)
            ->start($this->starts_at)
            ->end($this->ends_at)
            ->backgroundColor($color)
            ->extendedProps([
                'region' => $this->region?->name,
                'location' => $this->location,
                'cross_region' => $this->cross_region_override,
            ]);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /**
     * Users who should be notified when the schedule is published.
     * Currently the assigned instructor; expand here if multi-assignee
     * fan-out is added later.
     *
     * @return Collection<int, User>
     */
    public function affectedUsers(): Collection
    {
        return User::query()
            ->where('id', $this->instructor_id)
            ->get();
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cross_region_override' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
