<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CandidatePositionHr;
use Illuminate\Auth\Access\HandlesAuthorization;

class CandidatePositionHrPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CandidatePositionHr');
    }

    public function view(AuthUser $authUser, CandidatePositionHr $candidatePositionHr): bool
    {
        return $authUser->can('View:CandidatePositionHr');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CandidatePositionHr');
    }

    public function update(AuthUser $authUser, CandidatePositionHr $candidatePositionHr): bool
    {
        return $authUser->can('Update:CandidatePositionHr');
    }

    public function delete(AuthUser $authUser, CandidatePositionHr $candidatePositionHr): bool
    {
        return $authUser->can('Delete:CandidatePositionHr');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CandidatePositionHr');
    }

    public function restore(AuthUser $authUser, CandidatePositionHr $candidatePositionHr): bool
    {
        return $authUser->can('Restore:CandidatePositionHr');
    }

    public function forceDelete(AuthUser $authUser, CandidatePositionHr $candidatePositionHr): bool
    {
        return $authUser->can('ForceDelete:CandidatePositionHr');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CandidatePositionHr');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CandidatePositionHr');
    }

    public function replicate(AuthUser $authUser, CandidatePositionHr $candidatePositionHr): bool
    {
        return $authUser->can('Replicate:CandidatePositionHr');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CandidatePositionHr');
    }

}