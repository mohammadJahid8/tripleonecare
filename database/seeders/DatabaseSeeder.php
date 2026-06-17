<?php

namespace Database\Seeders;

use App\Authorization\CanonicalRoles;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $this->call([
            // FormsPermissionSeeder must run BEFORE ShieldSeeder: Shield grants
            // super_admin every permission that exists, so all Forms/CRM/ticket
            // permissions need to be created first.
            FormsPermissionSeeder::class,
            ShieldSeeder::class,
            DepartmentSeeder::class,
            RegionSeeder::class,
            DefaultPipelineSeeder::class,
            DefaultTicketCategoriesSeeder::class,
            KitTypesSeeder::class,
            AllowanceTypesSeeder::class,
            QualificationSeeder::class,
            CourseSeeder::class,
        ]);

        $bootstrapAdmins = [
            ['email' => 'admin@example.com', 'name' => 'Super Admin', 'password' => 'password'],
            ['email' => 'abdulrahman.mushref@yahoo.com', 'name' => 'Abdulrahman Mushref', 'password' => 'Almadina1!'],
            ['email' => 'Marcel@tripleonecare.nz', 'name' => 'Marcel Nelson', 'password' => 'abcde12345'],
        ];

        foreach ($bootstrapAdmins as $admin) {
            $user = User::firstOrCreate(
                ['email' => $admin['email']],
                ['name' => $admin['name'], 'password' => bcrypt($admin['password'])],
            );

            if (! $user->hasRole(CanonicalRoles::SUPER_ADMIN)) {
                $user->assignRole(CanonicalRoles::SUPER_ADMIN);
            }
        }
    }
}
