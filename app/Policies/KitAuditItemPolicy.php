<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\KitAuditItem;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class KitAuditItemPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:KitAuditItem');
    }

    public function view(AuthUser $authUser, KitAuditItem $kitAuditItem): bool
    {
        return $authUser->can('View:KitAuditItem');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:KitAuditItem');
    }

    public function update(AuthUser $authUser, KitAuditItem $kitAuditItem): bool
    {
        return $authUser->can('Update:KitAuditItem');
    }

    public function delete(AuthUser $authUser, KitAuditItem $kitAuditItem): bool
    {
        return $authUser->can('Delete:KitAuditItem');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:KitAuditItem');
    }
}
