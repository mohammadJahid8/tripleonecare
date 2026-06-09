<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\CanonicalRoles;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TicketReplyPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TicketReply');
    }

    public function view(AuthUser $authUser, TicketReply $reply): bool
    {
        if (! $authUser->can('View:TicketReply')) {
            return false;
        }

        if ($reply->is_internal && ! $this->isManager($authUser)) {
            return false;
        }

        return $authUser->can('view', $reply->ticket);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TicketReply');
    }

    public function update(AuthUser $authUser, TicketReply $reply): bool
    {
        if (! $authUser->can('Update:TicketReply')) {
            return false;
        }

        if ($this->isManager($authUser)) {
            return true;
        }

        return $reply->user_id === $authUser->id && ! $reply->is_internal;
    }

    public function delete(AuthUser $authUser, TicketReply $reply): bool
    {
        return $authUser->can('Delete:TicketReply') && $this->isManager($authUser);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TicketReply');
    }

    public function restore(AuthUser $authUser, TicketReply $reply): bool
    {
        return $authUser->can('Restore:TicketReply');
    }

    public function forceDelete(AuthUser $authUser, TicketReply $reply): bool
    {
        return $authUser->can('ForceDelete:TicketReply');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TicketReply');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TicketReply');
    }

    public function replicate(AuthUser $authUser, TicketReply $reply): bool
    {
        return $authUser->can('Replicate:TicketReply');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TicketReply');
    }

    private function isManager(AuthUser $authUser): bool
    {
        return $authUser instanceof User && $authUser->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
    }
}
