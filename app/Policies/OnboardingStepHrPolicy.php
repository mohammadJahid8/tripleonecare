<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\OnboardingStepHr;
use Illuminate\Auth\Access\HandlesAuthorization;

class OnboardingStepHrPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OnboardingStepHr');
    }

    public function view(AuthUser $authUser, OnboardingStepHr $onboardingStepHr): bool
    {
        return $authUser->can('View:OnboardingStepHr');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OnboardingStepHr');
    }

    public function update(AuthUser $authUser, OnboardingStepHr $onboardingStepHr): bool
    {
        return $authUser->can('Update:OnboardingStepHr');
    }

    public function delete(AuthUser $authUser, OnboardingStepHr $onboardingStepHr): bool
    {
        return $authUser->can('Delete:OnboardingStepHr');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OnboardingStepHr');
    }

    public function restore(AuthUser $authUser, OnboardingStepHr $onboardingStepHr): bool
    {
        return $authUser->can('Restore:OnboardingStepHr');
    }

    public function forceDelete(AuthUser $authUser, OnboardingStepHr $onboardingStepHr): bool
    {
        return $authUser->can('ForceDelete:OnboardingStepHr');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OnboardingStepHr');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OnboardingStepHr');
    }

    public function replicate(AuthUser $authUser, OnboardingStepHr $onboardingStepHr): bool
    {
        return $authUser->can('Replicate:OnboardingStepHr');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OnboardingStepHr');
    }

}