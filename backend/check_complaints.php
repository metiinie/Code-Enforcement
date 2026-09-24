<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Total complaints: " . \App\Models\Complaint::count() . "\n";
foreach (\App\Models\Complaint::latest()->take(10)->get() as $c) {
    echo "ID: {$c->id}, Ticket: {$c->ticket_number}, SubCity: {$c->sub_city_id}, Woreda: {$c->woreda_id}, Status: {$c->status}, Assigned: {$c->assigned_to}, Name: {$c->full_name}\n";
}

echo "\nUsers and roles:\n";
foreach (\App\Models\User::with('roles')->get() as $u) {
    $roles = $u->roles->pluck('name')->join(', ');
    echo "User {$u->id}: {$u->name} ({$u->email}) - Roles: [{$roles}], SubCity: {$u->sub_city_id}, Woreda: {$u->woreda_id}\n";
}
