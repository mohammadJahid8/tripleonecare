<?php

namespace App\Support;

use App\Filament\Resources\Timesheets\TimesheetResource;
use App\Mail\TimesheetSubmittedNotification;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TimesheetSubmissionMailer
{
    /**
     * Notify the submitter's assigned manager that a timesheet needs approval.
     * Resolves the manager bypassing the region scope, and never lets a mail
     * failure break the submission itself.
     */
    public static function notifyManager(Timesheet $timesheet): void
    {
        $managerId = User::withoutGlobalScope('belongsToRegion')
            ->whereKey($timesheet->user_id)
            ->value('direct_manager_id');

        if ($managerId === null) {
            return;
        }

        $manager = User::withoutGlobalScope('belongsToRegion')->find($managerId);

        if ($manager === null || blank($manager->email)) {
            return;
        }

        try {
            Mail::to($manager->email)->send(new TimesheetSubmittedNotification(
                submitterName: StaffName::full($timesheet->user) ?: 'A staff member',
                managerName: $manager->name ?? 'there',
                lineCount: $timesheet->entries()->count(),
                reviewUrl: self::reviewUrl($timesheet),
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function reviewUrl(Timesheet $timesheet): string
    {
        try {
            return TimesheetResource::getUrl('view', ['record' => $timesheet]);
        } catch (Throwable) {
            return '';
        }
    }
}
