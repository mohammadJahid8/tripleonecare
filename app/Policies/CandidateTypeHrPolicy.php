<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CandidateTypeHr;
use Illuminate\Auth\Access\HandlesAuthorization;

class CandidateTypeHrPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CandidateTypeHr');
    }

    public function view(AuthUser $authUser, CandidateTypeHr $candidateTypeHr): bool
    {
        return $authUser->can('View:CandidateTypeHr');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CandidateTypeHr');
    }

    public function update(AuthUser $authUser, CandidateTypeHr $candidateTypeHr): bool
    {
        return $authUser->can('Update:CandidateTypeHr');
    }

    public function delete(AuthUser $authUser, CandidateTypeHr $candidateTypeHr): bool
    {
        return $authUser->can('Delete:CandidateTypeHr');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CandidateTypeHr');
    }

    public function restore(AuthUser $authUser, CandidateTypeHr $candidateTypeHr): bool
    {
        return $authUser->can('Restore:CandidateTypeHr');
    }

    public function forceDelete(AuthUser $authUser, CandidateTypeHr $candidateTypeHr): bool
    {
        return $authUser->can('ForceDelete:CandidateTypeHr');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CandidateTypeHr');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CandidateTypeHr');
    }

    public function replicate(AuthUser $authUser, CandidateTypeHr $candidateTypeHr): bool
    {
        return $authUser->can('Replicate:CandidateTypeHr');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CandidateTypeHr');
    }

}