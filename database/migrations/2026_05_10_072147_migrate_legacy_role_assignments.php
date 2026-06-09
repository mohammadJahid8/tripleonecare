<?php

use App\Authorization\CanonicalRoles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $map = [
            'GM' => CanonicalRoles::NATIONAL_MANAGEMENT,
            'Management' => CanonicalRoles::NATIONAL_MANAGEMENT,
            'TL-Ops' => CanonicalRoles::REGIONAL_MANAGEMENT,
            'NSO' => CanonicalRoles::OFFICE_ADMIN,
            'Sales' => CanonicalRoles::OFFICE_ADMIN,
            'NTM' => CanonicalRoles::OFFICE_ADMIN,
            'Instructors' => CanonicalRoles::TRAINER,
            'Super Admin' => CanonicalRoles::SUPER_ADMIN,
        ];

        foreach ($map as $legacyName => $newName) {
            $legacy = Role::where('name', $legacyName)->first();
            $new = Role::where('name', $newName)->first();
            if (! $legacy || ! $new) {
                continue;
            }

            $conflictPairs = DB::table('model_has_roles')
                ->where('role_id', $legacy->id)
                ->whereExists(function ($q) use ($new) {
                    $q->select(DB::raw(1))
                        ->from('model_has_roles as canonical')
                        ->where('canonical.role_id', $new->id)
                        ->whereColumn('canonical.model_id', 'model_has_roles.model_id')
                        ->whereColumn('canonical.model_type', 'model_has_roles.model_type');
                })
                ->delete();

            DB::table('model_has_roles')
                ->where('role_id', $legacy->id)
                ->update(['role_id' => $new->id]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Not reversible — legacy roles are not restored automatically.
    }
};
