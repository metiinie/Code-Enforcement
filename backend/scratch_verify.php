<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$shifts = App\Models\Shift::all();
foreach ($shifts as $s) {
    echo "ID: {$s->id} | Name: {$s->name} | Start: {$s->start_eth} ({$s->start_cycle}) | End: {$s->end_eth} ({$s->end_cycle}) | Active: " . ($s->is_active ? 'Yes' : 'No') . "\n";
}
