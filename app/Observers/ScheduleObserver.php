<?php

namespace App\Observers;

use App\Models\Schedule;
use App\Notifications\ScheduleAssigned;
use App\Notifications\ScheduleChanged;
use Illuminate\Support\Carbon;

class ScheduleObserver
{
    private const NOTIFY_FIELDS = ['starts_at', 'ends_at', 'region_id', 'location', 'title'];

    public function created(Schedule $schedule): void
    {
        if ($schedule->instructor) {
            $schedule->instructor->notify(new ScheduleAssigned($schedule));
        }
    }

    public function updated(Schedule $schedule): void
    {
        if ($schedule->wasChanged('instructor_id')) {
            $schedule->unsetRelation('instructor');
            if ($schedule->instructor) {
                $schedule->instructor->notify(new ScheduleAssigned($schedule));
            }

            return;
        }

        $changedFields = array_intersect(self::NOTIFY_FIELDS, array_keys($schedule->getChanges()));

        if ($changedFields === [] || ! $schedule->instructor) {
            return;
        }

        $diff = [];
        foreach ($changedFields as $field) {
            $oldRaw = $schedule->getOriginal($field);
            $diff[$field] = [
                'old' => in_array($field, ['starts_at', 'ends_at'], true) && $oldRaw
                    ? Carbon::parse($oldRaw)
                    : $oldRaw,
                'new' => $schedule->{$field},
            ];
        }

        $schedule->instructor->notify(new ScheduleChanged($schedule, $diff));
    }
}
