<?php

namespace App\Policies;

use App\Authorization\CanonicalRoles;
use App\Enums\TimesheetStatus;
use App\Models\Timesheet;
use App\Models\User;

class TimesheetPolicy
{
    /**
     * Access is controlled by the Shield "Timesheet" permissions (so it is
     * assignable per role in the Roles editor) AND the timesheet business rules
     * (own records, draft-only edits, manager review).
     */
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Timesheet');
    }

    public function view(User $user, Timesheet $timesheet): bool
    {
        return $user->can('View:Timesheet')
            && ($this->owns($user, $timesheet) || $timesheet->isReviewableBy($user));
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Timesheet');
    }

    /**
     * A timesheet may only be edited by its owner while it is still a draft.
     */
    public function update(User $user, Timesheet $timesheet): bool
    {
        return $user->can('Update:Timesheet')
            && $this->owns($user, $timesheet)
            && $timesheet->status === TimesheetStatus::Draft;
    }

    public function delete(User $user, Timesheet $timesheet): bool
    {
        return $user->can('Delete:Timesheet')
            && ($this->isSiteAdmin($user)
                || ($this->owns($user, $timesheet) && $timesheet->status === TimesheetStatus::Draft));
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:Timesheet') && $this->isSiteAdmin($user);
    }

    public function restore(User $user, Timesheet $timesheet): bool
    {
        return $user->can('Restore:Timesheet') && $this->isSiteAdmin($user);
    }

    public function forceDelete(User $user, Timesheet $timesheet): bool
    {
        return $user->can('ForceDelete:Timesheet') && $this->isSiteAdmin($user);
    }

    /**
     * Approve / reject. Allowed for the submitter's direct manager or a site admin.
     */
    public function review(User $user, Timesheet $timesheet): bool
    {
        return $timesheet->isReviewableBy($user);
    }

    private function isSiteAdmin(User $user): bool
    {
        return $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::MANAGEMENT]);
    }

    private function owns(User $user, Timesheet $timesheet): bool
    {
        return $timesheet->user_id === $user->getKey();
    }
}
