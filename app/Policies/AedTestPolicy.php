<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AedTest;
use Illuminate\Auth\Access\HandlesAuthorization;

class AedTestPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AedTest');
    }

    public function view(AuthUser $authUser, AedTest $aedTest): bool
    {
        return $authUser->can('View:AedTest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AedTest');
    }

    public function update(AuthUser $authUser, AedTest $aedTest): bool
    {
        return $authUser->can('Update:AedTest');
    }

    public function delete(AuthUser $authUser, AedTest $aedTest): bool
    {
        return $authUser->can('Delete:AedTest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AedTest');
    }

    public function restore(AuthUser $authUser, AedTest $aedTest): bool
    {
        return $authUser->can('Restore:AedTest');
    }

    public function forceDelete(AuthUser $authUser, AedTest $aedTest): bool
    {
        return $authUser->can('ForceDelete:AedTest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AedTest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AedTest');
    }

    public function replicate(AuthUser $authUser, AedTest $aedTest): bool
    {
        return $authUser->can('Replicate:AedTest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AedTest');
    }

}