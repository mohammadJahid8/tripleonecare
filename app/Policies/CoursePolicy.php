<?php

namespace App\Policies;

use App\Authorization\CanonicalRoles;
use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, Course $course): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Course $course): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Course $course): bool
    {
        return $this->canManage($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function restore(User $user, Course $course): bool
    {
        return $this->canManage($user);
    }

    public function forceDelete(User $user, Course $course): bool
    {
        return $this->canManage($user);
    }

    private function canManage(User $user): bool
    {
        return $user->hasAnyRole([CanonicalRoles::SUPER_ADMIN, CanonicalRoles::NATIONAL_MANAGEMENT]);
    }
}
