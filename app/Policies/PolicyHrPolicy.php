<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PolicyHr;
use Illuminate\Auth\Access\HandlesAuthorization;

class PolicyHrPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PolicyHr');
    }

    public function view(AuthUser $authUser, PolicyHr $policyHr): bool
    {
        return $authUser->can('View:PolicyHr');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PolicyHr');
    }

    public function update(AuthUser $authUser, PolicyHr $policyHr): bool
    {
        return $authUser->can('Update:PolicyHr');
    }

    public function delete(AuthUser $authUser, PolicyHr $policyHr): bool
    {
        return $authUser->can('Delete:PolicyHr');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PolicyHr');
    }

    public function restore(AuthUser $authUser, PolicyHr $policyHr): bool
    {
        return $authUser->can('Restore:PolicyHr');
    }

    public function forceDelete(AuthUser $authUser, PolicyHr $policyHr): bool
    {
        return $authUser->can('ForceDelete:PolicyHr');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PolicyHr');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PolicyHr');
    }

    public function replicate(AuthUser $authUser, PolicyHr $policyHr): bool
    {
        return $authUser->can('Replicate:PolicyHr');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PolicyHr');
    }

}