<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KitAudit;
use Illuminate\Auth\Access\HandlesAuthorization;

class KitAuditPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KitAudit');
    }

    public function view(AuthUser $authUser, KitAudit $kitAudit): bool
    {
        return $authUser->can('View:KitAudit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KitAudit');
    }

    public function update(AuthUser $authUser, KitAudit $kitAudit): bool
    {
        return $authUser->can('Update:KitAudit');
    }

    public function delete(AuthUser $authUser, KitAudit $kitAudit): bool
    {
        return $authUser->can('Delete:KitAudit');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KitAudit');
    }

    public function restore(AuthUser $authUser, KitAudit $kitAudit): bool
    {
        return $authUser->can('Restore:KitAudit');
    }

    public function forceDelete(AuthUser $authUser, KitAudit $kitAudit): bool
    {
        return $authUser->can('ForceDelete:KitAudit');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KitAudit');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KitAudit');
    }

    public function replicate(AuthUser $authUser, KitAudit $kitAudit): bool
    {
        return $authUser->can('Replicate:KitAudit');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KitAudit');
    }

}