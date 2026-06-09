<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::whereIn('name', [
            'GM', 'Management', 'TL-Ops', 'NSO', 'Sales', 'NTM', 'Instructors', 'Super Admin',
        ])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Not reversible — legacy roles cannot be reconstructed.
    }
};
