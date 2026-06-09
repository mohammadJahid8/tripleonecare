<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CandidateHr;
use Illuminate\Auth\Access\HandlesAuthorization;

class CandidateHrPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CandidateHr');
    }

    public function view(AuthUser $authUser, CandidateHr $candidateHr): bool
    {
        return $authUser->can('View:CandidateHr');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CandidateHr');
    }

    public function update(AuthUser $authUser, CandidateHr $candidateHr): bool
    {
        return $authUser->can('Update:CandidateHr');
    }

    public function delete(AuthUser $authUser, CandidateHr $candidateHr): bool
    {
        return $authUser->can('Delete:CandidateHr');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CandidateHr');
    }

    public function restore(AuthUser $authUser, CandidateHr $candidateHr): bool
    {
        return $authUser->can('Restore:CandidateHr');
    }

    public function forceDelete(AuthUser $authUser, CandidateHr $candidateHr): bool
    {
        return $authUser->can('ForceDelete:CandidateHr');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CandidateHr');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CandidateHr');
    }

    public function replicate(AuthUser $authUser, CandidateHr $candidateHr): bool
    {
        return $authUser->can('Replicate:CandidateHr');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CandidateHr');
    }

}