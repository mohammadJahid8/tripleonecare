<?php

namespace App\Support;

use App\Models\Timesheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TimesheetCsv
{
    /**
     * @var list<string>
     */
    public const HEADERS = [
        'PayGroup',
        'Home Costing',
        'First Name',
        'Surname',
        'Employee Code',
        'StartTime',
        'EndTime',
        'Break Hours',
        'Worked Hours',
        'Costed To',
        'Approver',
        'Employee Comments',
        'Approver Comments',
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
            $approver = $timesheet->reviewer?->name;

            foreach ($timesheet->entries as $entry) {
                $rows[] = [
                    $timesheet->pay_group?->getLabel(),
                    $entry->region?->name,
                    $name['first'],
                    $name['surname'],
                    $timesheet->employee_code,
                    self::dateTime($entry->work_date, $entry->start_time),
                    self::dateTime($entry->work_date, $entry->end_time),
                    self::breakHours($entry->break_minutes),
                    $entry->worked_hours !== null ? (string) $entry->worked_hours : null,
                    $entry->costed_to?->getLabel(),
                    $approver,
                    $entry->comments,
                    $timesheet->review_comment,
                ];
            }
        }

        return $rows;
    }

    /**
     * Combine a work date and an "H:i" time into payroll's date-time format,
     * e.g. "06/04/2026 9:00:00 AM" (DD/MM/YYYY).
     */
    private static function dateTime(?Carbon $date, ?string $time): ?string
    {
        if ($date === null || $time === null || $time === '') {
            return null;
        }

        return Carbon::parse($date->format('Y-m-d').' '.$time)->format('d/m/Y g:i:s A');
    }

    /**
     * Break time expressed in hours (e.g. 15 min → "0.25", 30 min → "0.5").
     */
    private static function breakHours(?int $minutes): ?string
    {
        if ($minutes === null) {
            return null;
        }

        return rtrim(rtrim(number_format($minutes / 60, 2), '0'), '.');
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
            ->with(['user.staffProfile', 'reviewer', 'entries.course', 'entries.region'])
            ->orderBy('user_id')
            ->get();
    }
}
