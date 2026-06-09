<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\VehicleChecksheet;
use Illuminate\Auth\Access\HandlesAuthorization;

class VehicleChecksheetPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:VehicleChecksheet');
    }

    public function view(AuthUser $authUser, VehicleChecksheet $vehicleChecksheet): bool
    {
        return $authUser->can('View:VehicleChecksheet');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:VehicleChecksheet');
    }

    public function update(AuthUser $authUser, VehicleChecksheet $vehicleChecksheet): bool
    {
        return $authUser->can('Update:VehicleChecksheet');
    }

    public function delete(AuthUser $authUser, VehicleChecksheet $vehicleChecksheet): bool
    {
        return $authUser->can('Delete:VehicleChecksheet');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:VehicleChecksheet');
    }

    public function restore(AuthUser $authUser, VehicleChecksheet $vehicleChecksheet): bool
    {
        return $authUser->can('Restore:VehicleChecksheet');
    }

    public function forceDelete(AuthUser $authUser, VehicleChecksheet $vehicleChecksheet): bool
    {
        return $authUser->can('ForceDelete:VehicleChecksheet');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:VehicleChecksheet');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:VehicleChecksheet');
    }

    public function replicate(AuthUser $authUser, VehicleChecksheet $vehicleChecksheet): bool
    {
        return $authUser->can('Replicate:VehicleChecksheet');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:VehicleChecksheet');
    }

}