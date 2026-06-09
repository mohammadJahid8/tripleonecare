<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\FirstAidAudit;
use Illuminate\Auth\Access\HandlesAuthorization;

class FirstAidAuditPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FirstAidAudit');
    }

    public function view(AuthUser $authUser, FirstAidAudit $firstAidAudit): bool
    {
        return $authUser->can('View:FirstAidAudit');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FirstAidAudit');
    }

    public function update(AuthUser $authUser, FirstAidAudit $firstAidAudit): bool
    {
        return $authUser->can('Update:FirstAidAudit');
    }

    public function delete(AuthUser $authUser, FirstAidAudit $firstAidAudit): bool
    {
        return $authUser->can('Delete:FirstAidAudit');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FirstAidAudit');
    }

    public function restore(AuthUser $authUser, FirstAidAudit $firstAidAudit): bool
    {
        return $authUser->can('Restore:FirstAidAudit');
    }

    public function forceDelete(AuthUser $authUser, FirstAidAudit $firstAidAudit): bool
    {
        return $authUser->can('ForceDelete:FirstAidAudit');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FirstAidAudit');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FirstAidAudit');
    }

    public function replicate(AuthUser $authUser, FirstAidAudit $firstAidAudit): bool
    {
        return $authUser->can('Replicate:FirstAidAudit');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FirstAidAudit');
    }

}