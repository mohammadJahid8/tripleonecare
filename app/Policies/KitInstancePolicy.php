<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\KitInstance;
use Illuminate\Auth\Access\HandlesAuthorization;

class KitInstancePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KitInstance');
    }

    public function view(AuthUser $authUser, KitInstance $kitInstance): bool
    {
        return $authUser->can('View:KitInstance');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KitInstance');
    }

    public function update(AuthUser $authUser, KitInstance $kitInstance): bool
    {
        return $authUser->can('Update:KitInstance');
    }

    public function delete(AuthUser $authUser, KitInstance $kitInstance): bool
    {
        return $authUser->can('Delete:KitInstance');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KitInstance');
    }

    public function restore(AuthUser $authUser, KitInstance $kitInstance): bool
    {
        return $authUser->can('Restore:KitInstance');
    }

    public function forceDelete(AuthUser $authUser, KitInstance $kitInstance): bool
    {
        return $authUser->can('ForceDelete:KitInstance');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:KitInstance');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:KitInstance');
    }

    public function replicate(AuthUser $authUser, KitInstance $kitInstance): bool
    {
        return $authUser->can('Replicate:KitInstance');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:KitInstance');
    }

}