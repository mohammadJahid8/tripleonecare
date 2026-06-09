<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CandidateSourceHr;
use Illuminate\Auth\Access\HandlesAuthorization;

class CandidateSourceHrPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CandidateSourceHr');
    }

    public function view(AuthUser $authUser, CandidateSourceHr $candidateSourceHr): bool
    {
        return $authUser->can('View:CandidateSourceHr');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CandidateSourceHr');
    }

    public function update(AuthUser $authUser, CandidateSourceHr $candidateSourceHr): bool
    {
        return $authUser->can('Update:CandidateSourceHr');
    }

    public function delete(AuthUser $authUser, CandidateSourceHr $candidateSourceHr): bool
    {
        return $authUser->can('Delete:CandidateSourceHr');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CandidateSourceHr');
    }

    public function restore(AuthUser $authUser, CandidateSourceHr $candidateSourceHr): bool
    {
        return $authUser->can('Restore:CandidateSourceHr');
    }

    public function forceDelete(AuthUser $authUser, CandidateSourceHr $candidateSourceHr): bool
    {
        return $authUser->can('ForceDelete:CandidateSourceHr');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CandidateSourceHr');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CandidateSourceHr');
    }

    public function replicate(AuthUser $authUser, CandidateSourceHr $candidateSourceHr): bool
    {
        return $authUser->can('Replicate:CandidateSourceHr');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CandidateSourceHr');
    }

}