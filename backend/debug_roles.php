<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Roles in database:\n";
foreach (Spatie\Permission\Models\Role::all() as $r) {
    echo "  - ID: {$r->id}, Name: {$r->name}, Guard: {$r->guard_name}\n";
}

$u = App\Models\User::where('email', 'superadmin@gmail.com')->first();
echo "\nSuperadmin user:\n";
echo "  - ID: {$u->id}, Name: {$u->name}, Email: {$u->email}\n";
echo "  - Roles: " . implode(', ', $u->getRoleNames()->toArray()) . "\n";
echo "  - Permissions: " . implode(', ', $u->getAllPermissions()->pluck('name')->toArray()) . "\n";
