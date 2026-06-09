<?php

namespace App\Support;

use App\Models\Timesheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TimesheetCsv
{
    /**
     * @var list<string>
     */
    public const HEADERS = [
        'Date',
        'Costed To',
        'Course Completed',
        'Home Costing',
        'First Name',
        'Surname',
        'Start Time',
        'End Time',
        'Break time',
        'Worked Hours',
        'Comments',
    ];

    /**
     * Build one flat row per timesheet line item.
     *
     * @param  Collection<int, Timesheet>  $timesheets
     * @return list<list<string|null>>
     */
    public static function rows(Collection $timesheets): array
    {
        $rows = [];

        foreach ($timesheets as $timesheet) {
            $name = StaffName::parts($timesheet->user);

            foreach ($timesheet->entries as $entry) {
                $rows[] = [
                    $entry->work_date?->format('Y-m-d'),
                    $entry->costed_to?->getLabel(),
                    $entry->course?->name,
                    $entry->region?->name,
                    $name['first'],
                    $name['surname'],
                    $entry->start_time,
                    $entry->end_time,
                    $entry->break_minutes !== null ? (string) $entry->break_minutes : null,
                    $entry->worked_hours !== null ? (string) $entry->worked_hours : null,
                    $entry->comments,
                ];
            }
        }

        return $rows;
    }

    /**
     * Render the timesheets as a CSV string (with header row).
     *
     * @param  Collection<int, Timesheet>  $timesheets
     */
    public static function generate(Collection $timesheets): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, self::HEADERS);

        foreach (self::rows($timesheets) as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Eager-load everything the CSV needs, in submission order.
     *
     * @param  Builder<Timesheet>  $query
     * @return Collection<int, Timesheet>
     */
    public static function load($query): Collection
    {
        return $query
            ->with(['user.staffProfile', 'entries.course', 'entries.region'])
            ->orderBy('user_id')
            ->get();
    }
}
