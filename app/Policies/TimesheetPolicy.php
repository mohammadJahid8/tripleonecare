<?php

namespace App\Policies;

use App\Authorization\CanonicalRoles;
use App\Enums\TimesheetStatus;
use App\Models\Timesheet;
use App\Models\User;

class TimesheetPolicy
{
    /**
     * Every authenticated staff member may use the timesheet module.
     */
    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function view(User $user, Timesheet $timesheet): bool
    {
        return $this->owns($user, $timesheet) || $timesheet->isReviewableBy($user);
    }

    public function create(User $user): bool
    {
        return $this->isStaff($user);
    }

    /**
     * A timesheet may only be edited by its owner while it is still a draft.
     */
    public function update(User $user, Timesheet $timesheet): bool
    {
        return $this->owns($user, $timesheet) && $timesheet->status === TimesheetStatus::Draft;
    }

    public function delete(User $user, Timesheet $timesheet): bool
    {
        return $this->isSiteAdmin($user)
            || ($this->owns($user, $timesheet) && $timesheet->status === TimesheetStatus::Draft);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isSiteAdmin($user);
    }

    public function restore(User $user, Timesheet $timesheet): bool
    {
        return $this->isSiteAdmin($user);
    }

    public function forceDelete(User $user, Timesheet $timesheet): bool
    {
        return $this->isSiteAdmin($user);
    }

    /**
     * Approve / reject. Allowed for the submitter's direct manager or a site admin.
     */
    public function review(User $user, Timesheet $timesheet): bool
    {
        return $timesheet->isReviewableBy($user);
    }

    private function isStaff(User $user): bool
    {
        return $user->hasAnyRole(CanonicalRoles::all());
    }

    private function isSiteAdmin(User $user): bool
    {
        return $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
    }

    private function owns(User $user, Timesheet $timesheet): bool
    {
        return $timesheet->user_id === $user->getKey();
    }
}
