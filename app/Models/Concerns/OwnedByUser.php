<?php

namespace App\Models\Concerns;

use App\Authorization\CanonicalPermissions;
use Illuminate\Database\Eloquent\Builder;

trait OwnedByUser
{
    protected static function bootOwnedByUser(): void
    {
        static::addGlobalScope('ownedByUser', function (Builder $query): void {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            if ($user->can(CanonicalPermissions::VIEW_RECORDS_GLOBALLY)) {
                return;
            }
            if (! $user->can(CanonicalPermissions::VIEW_OWN_RECORDS_ONLY)) {
                return;
            }

            $query->where($query->getModel()->getTable().'.user_id', $user->id);
        });
    }
}
