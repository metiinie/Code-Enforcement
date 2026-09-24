<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$c = App\Models\Complaint::find(518);
if ($c) {
    echo "type: " . $c->complaint_type . "\n";
    echo "officer_badge: " . ($c->officer_badge ?? 'NULL') . "\n";
    echo "officer_name: " . ($c->officer_name ?? 'NULL') . "\n";
    echo "isInternalAffairs: " . ($c->isInternalAffairs() ? 'YES' : 'NO') . "\n";
} else {
    echo "Complaint 518 not found\n";
}

// Also check the assigned user 368
$u = App\Models\User::find(368);
if ($u) {
    echo "\nUser 368: " . $u->name . "\n";
    echo "Roles: " . $u->roles->pluck('name')->join(', ') . "\n";
}
