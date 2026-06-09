<?php

namespace App\Models\Concerns;

use App\Authorization\CanonicalPermissions;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToRegion
{
    protected static function bootBelongsToRegion(): void
    {
        static::addGlobalScope('belongsToRegion', function (Builder $query): void {
            if ($query->getModel() instanceof User && ! Auth::guard()->hasUser()) {
                return;
            }

            $user = Auth::user();
            if (! $user) {
                return;
            }
            if ($user->can(CanonicalPermissions::BYPASS_REGION_SCOPE)) {
                return;
            }

            $regionId = $user->region_id;
            if ($regionId === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where($query->getModel()->getTable().'.region_id', $regionId);
        });
    }
}
