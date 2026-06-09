<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\CanonicalRoles;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CrmActivityPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CrmActivity');
    }

    public function view(AuthUser $authUser, CrmActivity $activity): bool
    {
        if (! $authUser->can('View:CrmActivity')) {
            return false;
        }

        return $this->canSeeSubject($authUser, $activity);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CrmActivity');
    }

    public function update(AuthUser $authUser, CrmActivity $activity): bool
    {
        if (! $authUser->can('Update:CrmActivity')) {
            return false;
        }

        if (! $this->canSeeSubject($authUser, $activity)) {
            return false;
        }

        if ($authUser instanceof User && $authUser->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT])) {
            return true;
        }

        return $activity->user_id === $authUser->id;
    }

    public function delete(AuthUser $authUser, CrmActivity $activity): bool
    {
        if (! $authUser->can('Delete:CrmActivity')) {
            return false;
        }

        return $this->update($authUser, $activity);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CrmActivity');
    }

    public function restore(AuthUser $authUser, CrmActivity $activity): bool
    {
        return $authUser->can('Restore:CrmActivity');
    }

    public function forceDelete(AuthUser $authUser, CrmActivity $activity): bool
    {
        return $authUser->can('ForceDelete:CrmActivity');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CrmActivity');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CrmActivity');
    }

    public function replicate(AuthUser $authUser, CrmActivity $activity): bool
    {
        return $authUser->can('Replicate:CrmActivity');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CrmActivity');
    }

    private function canSeeSubject(AuthUser $authUser, CrmActivity $activity): bool
    {
        $subject = $activity->subject;

        if ($subject instanceof Contact) {
            return $authUser->can('view', $subject);
        }

        if ($subject instanceof Deal) {
            return $authUser->can('view', $subject);
        }

        return true;
    }
}
