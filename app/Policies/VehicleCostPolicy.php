<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\CanonicalPermissions;
use App\Models\VehicleCost;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class VehicleCostPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }

    public function view(AuthUser $authUser, VehicleCost $vehicleCost): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }

    public function update(AuthUser $authUser, VehicleCost $vehicleCost): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }

    public function delete(AuthUser $authUser, VehicleCost $vehicleCost): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }

    public function restore(AuthUser $authUser, VehicleCost $vehicleCost): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }

    public function forceDelete(AuthUser $authUser, VehicleCost $vehicleCost): bool
    {
        return $authUser->can(CanonicalPermissions::MANAGE_VEHICLES);
    }
}
