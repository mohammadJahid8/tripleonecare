<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class TicketAttachmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TicketAttachment');
    }

    public function view(AuthUser $authUser, TicketAttachment $attachment): bool
    {
        if (! $authUser->can('View:TicketAttachment')) {
            return false;
        }

        return $this->canAccessParent($authUser, $attachment);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TicketAttachment');
    }

    public function update(AuthUser $authUser, TicketAttachment $attachment): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, TicketAttachment $attachment): bool
    {
        if (! $authUser->can('Delete:TicketAttachment')) {
            return false;
        }

        return $attachment->uploaded_by_id === $authUser->id
            || $this->canAccessParent($authUser, $attachment);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TicketAttachment');
    }

    public function restore(AuthUser $authUser, TicketAttachment $attachment): bool
    {
        return $authUser->can('Restore:TicketAttachment');
    }

    public function forceDelete(AuthUser $authUser, TicketAttachment $attachment): bool
    {
        return $authUser->can('ForceDelete:TicketAttachment');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TicketAttachment');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TicketAttachment');
    }

    public function replicate(AuthUser $authUser, TicketAttachment $attachment): bool
    {
        return $authUser->can('Replicate:TicketAttachment');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TicketAttachment');
    }

    private function canAccessParent(AuthUser $authUser, TicketAttachment $attachment): bool
    {
        $parent = $attachment->attachable;

        if ($parent instanceof Ticket) {
            return $authUser->can('view', $parent);
        }

        if ($parent instanceof TicketReply) {
            return $authUser->can('view', $parent);
        }

        return false;
    }
}
