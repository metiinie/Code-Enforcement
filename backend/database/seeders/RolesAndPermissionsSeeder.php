<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Define all application permissions
        $permissions = [
            // System Administration
            'manage_users',
            'manage_roles',
            'manage_settings',

            // Campaigns (Information & Awareness)
            'create_campaigns',
            'view_campaigns',
            'edit_campaigns',
            'delete_campaigns',

            // Awareness Engagement Logs
            'create_engagements',
            'view_engagements',
            'edit_engagements',
            'delete_engagements',
            'approve_engagements',
            'reject_engagements',
            'verify_tips',

            // Complaints & Grievances
            'view_complaints',
            'manage_complaints',
            'delete_complaints',
            'assign_cases',

            // Whistleblowing & Hotline Intake
            'report_tips',
            'create_call_tips',
            'view_own_call_tips',
            'review_supervisor_call_tips',
            'review_director_call_tips',
            'manage_call_tip_workflow',
            'manage_sub_city_call_tips',
            'manage_woreda_call_tips',

            // Violations, Sanctions & Assets
            'create_violation_records',
            'view_violation_records',
            'edit_violation_records',
            'issue_penalty_receipts',
            'issue_warning_letters',
            'seize_assets',
            'verify_violations',
            'manage_violators',
            'manage_penalty_schedules',
            'manage_confiscated_assets',
            'track_payments',
            'escalate_to_court',
            'escalate_to_task_force',
            'manage_penalty_action',

            // Paramilitary Shift & Attendance
            'view_shifts',
            'manage_shifts',
            'assign_shifts',
            'view_attendance',
            'manage_attendance',
            'verify_attendance',
            'override_attendance_lock',
            'approve_shift_swap',
            'submit_shift_report',
            'view_shift_reports',

            // Logistics & Inventory
            'manage_inventory',

            // Reports & Observability
            'view_reports',
            'view_all_reports',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // 2. Create the 8 Core Target Roles
        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $superAdmin->syncPermissions(Permission::all());

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions([
            'manage_users',
            'manage_settings',
            'create_campaigns',
            'view_campaigns',
            'edit_campaigns',
            'delete_campaigns',
            'view_engagements',
            'delete_engagements',
            'view_reports',
            'view_all_reports',
            'view_complaints',
            'manage_complaints',
            'delete_complaints',
            'assign_cases',
            'manage_penalty_schedules',
            'manage_inventory',
            'manage_sub_city_call_tips',
            'manage_woreda_call_tips',
            'manage_call_tip_workflow',
            'review_supervisor_call_tips',
            'review_director_call_tips',
            'view_shifts',
            'manage_shifts',
            'assign_shifts',
            'view_attendance',
            'manage_attendance',
            'verify_attendance',
            'override_attendance_lock',
            'view_shift_reports',
            'create_violation_records',
            'view_violation_records',
            'edit_violation_records',
            'issue_penalty_receipts',
            'issue_warning_letters',
            'seize_assets',
            'verify_violations',
            'manage_violators',
            'manage_confiscated_assets',
            'track_payments',
            'escalate_to_court',
            'escalate_to_task_force',
            'manage_penalty_action',
        ]);

        $callCenterAgent = Role::findOrCreate('call_center_agent', 'web');
        $callCenterAgent->syncPermissions([
            'report_tips',
            'create_call_tips',
            'view_own_call_tips',
        ]);

        $callCenterManager = Role::findOrCreate('call_center_manager', 'web');
        $callCenterManager->syncPermissions([
            'view_own_call_tips',
            'review_director_call_tips',
            'review_supervisor_call_tips',
            'manage_call_tip_workflow',
            'view_reports',
        ]);

        $woredaCoordinator = Role::findOrCreate('woreda_coordinator', 'web');
        $woredaCoordinator->syncPermissions([
            'view_campaigns',
            'create_engagements',
            'view_engagements',
            'edit_engagements',
            'delete_engagements',
            'approve_engagements',
            'reject_engagements',
            'verify_tips',
            'manage_woreda_call_tips',
            'view_reports',
        ]);

        $supervisor = Role::findOrCreate('supervisor', 'web');
        $supervisor->syncPermissions([
            'view_complaints',
            'manage_complaints',
            'assign_cases',
            'view_reports',
            'view_shifts',
            'assign_shifts',
            'view_attendance',
            'verify_attendance',
            'approve_shift_swap',
            'view_shift_reports',
            'view_violation_records',
            'edit_violation_records',
            'verify_violations',
            'manage_violators',
            'manage_confiscated_assets',
            'track_payments',
            'escalate_to_court',
            'escalate_to_task_force',
            'review_supervisor_call_tips',
            'manage_sub_city_call_tips',
            'manage_woreda_call_tips',
        ]);

        $fieldOfficer = Role::findOrCreate('field_officer', 'web');
        $fieldOfficer->syncPermissions([
            'view_campaigns',
            'create_engagements',
            'view_engagements',
            'edit_engagements',
            'view_complaints',
            'manage_complaints',
            'view_shifts',
            'manage_attendance',
            'submit_shift_report',
            'create_violation_records',
            'view_violation_records',
            'issue_warning_letters',
            'seize_assets',
            'manage_violators',
            'manage_woreda_call_tips',
        ]);

        $enforcementOfficer = Role::findOrCreate('enforcement_officer', 'web');
        $enforcementOfficer->syncPermissions([
            'manage_penalty_action',
            'create_violation_records',
            'view_violation_records',
            'edit_violation_records',
            'issue_penalty_receipts',
            'issue_warning_letters',
            'seize_assets',
            'manage_violators',
            'manage_confiscated_assets',
            'track_payments',
            'escalate_to_court',
            'escalate_to_task_force',
            'manage_sub_city_call_tips',
            'manage_woreda_call_tips',
            'view_shifts',
            'manage_attendance',
            'view_attendance',
            'submit_shift_report',
        ]);

        $officerRole = Role::findOrCreate('officer', 'web');
        $officerRole->syncPermissions([
            'view_campaigns',
            'create_engagements',
            'view_engagements',
            'edit_engagements',
            'view_complaints',
            'manage_complaints',
            'view_shifts',
            'manage_attendance',
            'view_attendance',
            'submit_shift_report',
            'create_violation_records',
            'view_violation_records',
            'issue_warning_letters',
            'manage_violators',
            'manage_woreda_call_tips',
        ]);

        // 3. Seed Default Demo Users with @gmail.com and password "123456" aligned to Bole Sub-City (4) & Woreda 36
        $demoUsers = [
            [
                'name'        => 'Super Admin',
                'email'       => 'superadmin@gmail.com',
                'username'    => 'superadmin',
                'password'    => '123456',
                'role'        => 'super_admin',
                'sub_city_id' => null,
                'woreda_id'   => null,
                'sub_city'    => null,
                'woreda'      => null,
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
                'name'        => 'Call Center Agent',
                'email'       => 'callcenter.agent@gmail.com',
                'username'    => 'callcenter.agent',
                'password'    => '123456',
                'role'        => 'call_center_agent',
                'sub_city_id' => null,
                'woreda_id'   => null,
                'sub_city'    => null,
                'woreda'      => null,
            ],
            [
                'name'        => 'Call Center Manager',
                'email'       => 'callcenter.manager@gmail.com',
                'username'    => 'callcenter.manager',
                'password'    => '123456',
                'role'        => 'call_center_manager',
                'sub_city_id' => null,
                'woreda_id'   => null,
                'sub_city'    => null,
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
                'name'        => 'Operations Supervisor',
                'email'       => 'supervisor@gmail.com',
                'username'    => 'supervisor',
                'password'    => '123456',
                'role'        => 'supervisor',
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
            [
                'name'        => 'Enforcement & Seizures Officer',
                'email'       => 'enforcement.officer@gmail.com',
                'username'    => 'enforcement.officer',
                'password'    => '123456',
                'role'        => 'enforcement_officer',
                'sub_city_id' => 4,
                'woreda_id'   => 36,
                'sub_city'    => 'Bole',
                'woreda'      => 'Woreda 01',
            ],
        ];

        // 4. Ensure standard Department exists for officer assignments
        $defaultDept = \App\Models\Department::firstOrCreate(
            ['code' => 'ENF_OPS'],
            [
                'name_en'     => 'Code Enforcement Operations',
                'name_am'     => 'የደንብ ማስከበር ስራዎች ክፍል',
                'description' => 'Municipal code enforcement and patrol operations',
            ]
        );

        $seededUserIds = [];

        foreach ($demoUsers as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name'        => $data['name'],
                    'username'    => $data['username'],
                    'password'    => Hash::make($data['password']),
                    'sub_city_id' => $data['sub_city_id'] ?? null,
                    'woreda_id'   => $data['woreda_id'] ?? null,
                    'sub_city'    => $data['sub_city'] ?? null,
                    'woreda'      => $data['woreda'] ?? null,
                ]
            );

            $user->syncRoles([$data['role']]);
            $seededUserIds[] = $user->id;

            // Provision Officer profile for operational and investigative roles so case assignment succeeds
            if (in_array($data['role'], ['super_admin', 'admin', 'call_center_manager', 'supervisor', 'field_officer', 'enforcement_officer'])) {
                \App\Models\Officer::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'badge_number'  => 'BADGE-' . strtoupper(str_replace('.', '', $data['username'])),
                        'department_id' => $defaultDept->id,
                        'rank'          => match ($data['role']) {
                            'super_admin'         => 'Chief Inspector / Director',
                            'admin'               => 'Administrative Inspector',
                            'call_center_manager' => 'Internal Affairs Investigator',
                            'supervisor'          => 'Supervisor',
                            'enforcement_officer' => 'Senior Enforcement Officer',
                            default               => 'Patrol Officer',
                        },
                        'is_available'  => true,
                    ]
                );
            }
        }

        // 5. Remove any other user credentials outside of the 8 aligned roles
        $otherUsers = User::whereNotIn('id', $seededUserIds)->get();
        if ($otherUsers->isNotEmpty()) {
            $fallbackAdminId = $seededUserIds[0] ?? null;
            \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();

            foreach ($otherUsers as $oldUser) {
                // Reassign created/owned entities to super_admin or null to preserve referential integrity
                if (\Illuminate\Support\Facades\Schema::hasTable('tips') && \Illuminate\Support\Facades\Schema::hasColumn('tips', 'created_by')) {
                    \Illuminate\Support\Facades\DB::table('tips')->where('created_by', $oldUser->id)->update(['created_by' => $fallbackAdminId]);
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('complaints') && \Illuminate\Support\Facades\Schema::hasColumn('complaints', 'assigned_to')) {
                    \Illuminate\Support\Facades\DB::table('complaints')->where('assigned_to', $oldUser->id)->update(['assigned_to' => null]);
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('officers')) {
                    \Illuminate\Support\Facades\DB::table('officers')->where('user_id', $oldUser->id)->delete();
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('penalty_receipts')) {
                    \Illuminate\Support\Facades\DB::table('penalty_receipts')->where('issued_by', $oldUser->id)->update(['issued_by' => $fallbackAdminId]);
                    \Illuminate\Support\Facades\DB::table('penalty_receipts')->where('witness_officer_1', $oldUser->id)->update(['witness_officer_1' => null]);
                    \Illuminate\Support\Facades\DB::table('penalty_receipts')->where('witness_officer_2', $oldUser->id)->update(['witness_officer_2' => null]);
                    \Illuminate\Support\Facades\DB::table('penalty_receipts')->where('witness_officer_3', $oldUser->id)->update(['witness_officer_3' => null]);
                }
                if (\Illuminate\Support\Facades\Schema::hasTable('violation_records')) {
                    \Illuminate\Support\Facades\DB::table('violation_records')->where('reported_by', $oldUser->id)->update(['reported_by' => $fallbackAdminId]);
                    \Illuminate\Support\Facades\DB::table('violation_records')->where('verified_by', $oldUser->id)->update(['verified_by' => $fallbackAdminId]);
                }
                $oldUser->roles()->detach();
                $oldUser->permissions()->detach();
                $oldUser->delete();
            }

            \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        }

        // Clean up legacy roles if they still linger in memory/cache
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        echo "✅ 8 Core Roles & Permissions Seeded Successfully!\n";
        echo "   All 8 demo accounts aligned to Bole Sub-City (4) & Woreda 36 with password: '123456'\n";
        echo "   All other role credentials removed.\n";
    }
}