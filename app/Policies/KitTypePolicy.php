<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KitType;
use Illuminate\Auth\Access\HandlesAuthorization;

class KitTypePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KitType');
    }

    public function view(AuthUser $authUser, KitType $kitType): bool
    {
        return $authUser->can('View:KitType');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KitType');
    }

    public function update(AuthUser $authUser, KitType $kitType): bool
    {
        return $authUser->can('Update:KitType');
    }

    public function delete(AuthUser $authUser, KitType $kitType): bool
    {
        return $authUser->can('Delete:KitType');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KitType');
    }

    public function restore(AuthUser $authUser, KitType $kitType): bool
    {
        return $authUser->can('Restore:KitType');
    }

    public function forceDelete(AuthUser $authUser, KitType $kitType): bool
    {
        return $authUser->can('ForceDelete:KitType');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KitType');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KitType');
    }

    public function replicate(AuthUser $authUser, KitType $kitType): bool
    {
        return $authUser->can('Replicate:KitType');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KitType');
    }

}