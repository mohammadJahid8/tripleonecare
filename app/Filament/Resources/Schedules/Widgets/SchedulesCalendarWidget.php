<?php

namespace App\Filament\Resources\Schedules\Widgets;

use App\Models\Schedule;
use Guava\Calendar\Filament\CalendarWidget;
use Guava\Calendar\ValueObjects\FetchInfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class SchedulesCalendarWidget extends CalendarWidget
{
    protected int|string|array $columnSpan = 'full';

    public ?int $regionFilter = null;

    public ?int $instructorFilter = null;

    public bool $mineOnly = false;

    protected function getEvents(FetchInfo $info): Collection|array|Builder|EloquentCollection
    {
        return Schedule::query()
            ->with(['instructor:id,name', 'region:id,name,color'])
            ->whereDate('ends_at', '>=', $info->start)
            ->whereDate('starts_at', '<=', $info->end)
            ->when($this->regionFilter, fn (Builder $q, int $id) => $q->where('region_id', $id))
            ->when($this->instructorFilter, fn (Builder $q, int $id) => $q->where('instructor_id', $id))
            ->when($this->mineOnly, fn (Builder $q) => $q->where('instructor_id', auth()->id()));
    }
}
