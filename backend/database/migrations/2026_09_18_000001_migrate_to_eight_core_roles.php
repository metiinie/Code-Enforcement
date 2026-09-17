<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Consolidates 11 legacy/fragmented roles into the 8 core authenticated roles.
     */
    public function up(): void
    {
        // 1. Reset Spatie permission cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Ensure all 8 target roles exist with guard 'web'
        $targetRoles = [
            'super_admin',
            'admin',
            'call_center_agent',
            'call_center_manager',
            'woreda_coordinator',
            'supervisor',
            'field_officer',
            'enforcement_officer',
        ];

        $roleModels = [];
        foreach ($targetRoles as $roleName) {
            $roleModels[$roleName] = Role::firstOrCreate([
                'name'       => $roleName,
                'guard_name' => 'web',
            ]);
        }

        // 3. Mapping from legacy roles to new target roles
        $legacyMapping = [
            'paramilitary'            => 'field_officer',
            'officer'                 => 'field_officer',
            'woreda_officer'          => 'field_officer',
            'penalty_action_officer'  => 'enforcement_officer',
            'sub_city_officer'        => 'enforcement_officer',
            'call_record_officer'     => 'call_center_agent',
            'call_center_director'    => 'call_center_manager',
        ];

        // 4. Migrate user role assignments in model_has_roles
        foreach ($legacyMapping as $oldRoleName => $newRoleName) {
            $oldRole = DB::table('roles')->where('name', $oldRoleName)->where('guard_name', 'web')->first();
            if (! $oldRole) {
                continue;
            }

            $newRoleId = $roleModels[$newRoleName]->id;

            // Find all model assignments for old role
            $assignments = DB::table('model_has_roles')->where('role_id', $oldRole->id)->get();

            foreach ($assignments as $assignment) {
                // Check if target assignment already exists for this model
                $exists = DB::table('model_has_roles')
                    ->where('role_id', $newRoleId)
                    ->where('model_type', $assignment->model_type)
                    ->where('model_id', $assignment->model_id)
                    ->exists();

                if (! $exists) {
                    DB::table('model_has_roles')->insert([
                        'role_id'    => $newRoleId,
                        'model_type' => $assignment->model_type,
                        'model_id'   => $assignment->model_id,
                    ]);
                }
            }

            // Remove legacy assignments and role
            DB::table('model_has_roles')->where('role_id', $oldRole->id)->delete();
            DB::table('role_has_permissions')->where('role_id', $oldRole->id)->delete();
            DB::table('roles')->where('id', $oldRole->id)->delete();
        }

        // 5. Clear cached permissions again
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reversal keeps the 8 clean roles to prevent breaking RBAC integrity.
    }
};
