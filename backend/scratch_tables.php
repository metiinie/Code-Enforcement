<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Schema;

$tables = ['shifts', 'shift_assignments', 'attendances', 'shift_swaps', 'daily_shift_reports', 'leave_requests'];
foreach ($tables as $t) {
    echo "=== $t ===\n";
    echo implode(', ', Schema::getColumnListing($t)) . "\n\n";
}
