<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\ShiftAssignment;
use App\Models\Shift;
use Illuminate\Support\Carbon;

foreach (['supervisor@gmail.com', 'field.officer@gmail.com', 'superadmin@gmail.com', 'admin@gmail.com'] as $email) {
    $u = User::where('email', $email)->first();
    echo $email . " -> can manage_attendance: " . ($u && $u->can('manage_attendance') ? 'YES' : 'NO') . "\n";
}

echo "=== ALL SHIFT ASSIGNMENTS ===\n";
foreach (\App\Models\ShiftAssignment::with(['employee', 'shift'])->get() as $a) {
    echo "ID: {$a->id} | Emp: {$a->employee?->full_name_am} (ID: {$a->employee_id}) | Shift: {$a->shift?->name} | Block: {$a->block} | Status: {$a->status} | Start: {$a->assigned_date} | End: {$a->end_date}\n";
}
