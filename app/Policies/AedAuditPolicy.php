<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AedAudit;
use Illuminate\Auth\Access\HandlesAuthorization;

class AedAuditPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AedAudit');
    }

    public function view(AuthUser $authUser, AedAudit $aedAudit): bool
    {
        return $authUser->can('View:AedAudit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AedAudit');
    }

    public function update(AuthUser $authUser, AedAudit $aedAudit): bool
    {
        return $authUser->can('Update:AedAudit');
    }

    public function delete(AuthUser $authUser, AedAudit $aedAudit): bool
    {
        return $authUser->can('Delete:AedAudit');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AedAudit');
    }

    public function restore(AuthUser $authUser, AedAudit $aedAudit): bool
    {
        return $authUser->can('Restore:AedAudit');
    }

    public function forceDelete(AuthUser $authUser, AedAudit $aedAudit): bool
    {
        return $authUser->can('ForceDelete:AedAudit');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AedAudit');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AedAudit');
    }

    public function replicate(AuthUser $authUser, AedAudit $aedAudit): bool
    {
        return $authUser->can('Replicate:AedAudit');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AedAudit');
    }

}