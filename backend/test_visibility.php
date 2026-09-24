<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;

echo "=== ALL COMPLAINTS IN DATABASE ===\n";
foreach (Complaint::all() as $c) {
    echo "ID: {$c->id}, Ticket: {$c->ticket_number}, Name: {$c->full_name}, SubCity: " . var_export($c->sub_city_id, true) . ", Woreda: " . var_export($c->woreda_id, true) . ", Status: {$c->status}, Assigned: " . var_export($c->assigned_to, true) . "\n";
}

echo "\n=== QUERY FOR EACH USER ===\n";
foreach (User::all() as $user) {
    auth()->login($user);
    $q = ComplaintResource::getEloquentQuery();
    echo "User {$user->email} ({$user->name}): " . $q->count() . " complaints visible.\n";
    if ($q->count() > 0) {
        $ids = $q->pluck('id')->join(', ');
        echo "   Visible IDs: [{$ids}]\n";
    }
}
