<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AedConsumable;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class AedConsumablePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AedConsumable');
    }

    public function view(AuthUser $authUser, AedConsumable $aedConsumable): bool
    {
        return $authUser->can('View:AedConsumable');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AedConsumable');
    }

    public function update(AuthUser $authUser, AedConsumable $aedConsumable): bool
    {
        return $authUser->can('Update:AedConsumable');
    }

    public function delete(AuthUser $authUser, AedConsumable $aedConsumable): bool
    {
        return $authUser->can('Delete:AedConsumable');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AedConsumable');
    }
}
