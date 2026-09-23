<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Hash;

/**
 * Module One Role Seeder
 *
 * Information & Awareness Management (Module One)
 * Role Hierarchy:
 *   super_admin → admin → woreda_coordinator → field_officer
 */
class ModuleOneRolesSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Ensure roles exist
        Role::findOrCreate('super_admin', 'web');
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('woreda_coordinator', 'web');
        Role::findOrCreate('field_officer', 'web');

        // Create or update demo users
        $users = [
            [
                'name'     => 'Super Admin',
                'email'    => 'superadmin@gmail.com',
                'username' => 'superadmin',
                'password' => '123456',
                'role'     => 'super_admin',
            ],
            [
                'name'        => 'City Admin',
                'email'       => 'admin@gmail.com',
                'username'    => 'admin',
                'password'    => '123456',
                'role'        => 'admin',
                'sub_city_id' => 4,
                'woreda_id'   => null,
                'sub_city'    => 'Bole',
                'woreda'      => null,
            ],
            [
                'name'        => 'Woreda Coordinator',
                'email'       => 'coordinator@gmail.com',
                'username'    => 'coordinator',
                'password'    => '123456',
                'role'        => 'woreda_coordinator',
                'sub_city_id' => 4,
                'woreda_id'   => 36,
                'sub_city'    => 'Bole',
                'woreda'      => 'Woreda 01',
            ],
            [
                'name'        => 'Field Patrol Officer',
                'email'       => 'field.officer@gmail.com',
                'username'    => 'field.officer',
                'password'    => '123456',
                'role'        => 'field_officer',
                'sub_city_id' => 4,
                'woreda_id'   => 36,
                'sub_city'    => 'Bole',
                'woreda'      => 'Woreda 01',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name'        => $userData['name'],
                    'username'    => $userData['username'],
                    'password'    => Hash::make($userData['password']),
                    'sub_city_id' => $userData['sub_city_id'] ?? null,
                    'woreda_id'   => $userData['woreda_id'] ?? null,
                    'sub_city'    => $userData['sub_city'] ?? null,
                    'woreda'      => $userData['woreda'] ?? null,
                ]
            );
            $user->syncRoles([$userData['role']]);
        }

        $this->command->info('✅ Module One Demo Users provisioned (email: ...@gmail.com, pass: 123456).');
    }
}
