<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Reimbursement;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReimbursementPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Reimbursement');
    }

    public function view(AuthUser $authUser, Reimbursement $reimbursement): bool
    {
        return $authUser->can('View:Reimbursement');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Reimbursement');
    }

    public function update(AuthUser $authUser, Reimbursement $reimbursement): bool
    {
        return $authUser->can('Update:Reimbursement');
    }

    public function delete(AuthUser $authUser, Reimbursement $reimbursement): bool
    {
        return $authUser->can('Delete:Reimbursement');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Reimbursement');
    }

    public function restore(AuthUser $authUser, Reimbursement $reimbursement): bool
    {
        return $authUser->can('Restore:Reimbursement');
    }

    public function forceDelete(AuthUser $authUser, Reimbursement $reimbursement): bool
    {
        return $authUser->can('ForceDelete:Reimbursement');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Reimbursement');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Reimbursement');
    }

    public function replicate(AuthUser $authUser, Reimbursement $reimbursement): bool
    {
        return $authUser->can('Replicate:Reimbursement');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Reimbursement');
    }

}