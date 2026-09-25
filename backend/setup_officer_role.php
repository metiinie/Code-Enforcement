<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

$role = Role::firstOrCreate(['name' => 'officer', 'guard_name' => 'web']);
$fieldOfficer = Role::where('name', 'field_officer')->first();
if ($fieldOfficer) {
    $role->syncPermissions($fieldOfficer->permissions);
}
echo "Officer role exists with ID {$role->id} and {$role->permissions()->count()} permissions.\n";

// Also check manage_attendance permission on admin and enforcement_officer
$perm = Permission::where('name', 'manage_attendance')->first();
if ($perm) {
    echo "manage_attendance permission exists (ID: {$perm->id}). Roles having it:\n";
    foreach (Role::all() as $r) {
        if ($r->hasPermissionTo('manage_attendance')) {
            echo " - {$r->name}\n";
        }
    }
} else {
    echo "manage_attendance permission does NOT exist.\n";
}
