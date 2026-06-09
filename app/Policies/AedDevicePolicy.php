<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AedDevice;
use Illuminate\Auth\Access\HandlesAuthorization;

class AedDevicePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AedDevice');
    }

    public function view(AuthUser $authUser, AedDevice $aedDevice): bool
    {
        return $authUser->can('View:AedDevice');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AedDevice');
    }

    public function update(AuthUser $authUser, AedDevice $aedDevice): bool
    {
        return $authUser->can('Update:AedDevice');
    }

    public function delete(AuthUser $authUser, AedDevice $aedDevice): bool
    {
        return $authUser->can('Delete:AedDevice');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AedDevice');
    }

    public function restore(AuthUser $authUser, AedDevice $aedDevice): bool
    {
        return $authUser->can('Restore:AedDevice');
    }

    public function forceDelete(AuthUser $authUser, AedDevice $aedDevice): bool
    {
        return $authUser->can('ForceDelete:AedDevice');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AedDevice');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AedDevice');
    }

    public function replicate(AuthUser $authUser, AedDevice $aedDevice): bool
    {
        return $authUser->can('Replicate:AedDevice');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AedDevice');
    }

}