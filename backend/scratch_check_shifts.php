<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Shift;
use App\Models\Employee;
use App\Models\User;
use App\Models\ShiftAssignment;

echo "=== SHIFTS ===\n";
foreach (Shift::all() as $s) {
    echo "ID: {$s->id} | {$s->name} | {$s->start_eth} {$s->start_cycle} - {$s->end_eth} {$s->end_cycle} | Active: {$s->is_active}\n";
}

echo "\n=== SUPERVISOR ===\n";
$sup = User::where('email', 'supervisor@gmail.com')->first();
if ($sup) {
    $empSup = Employee::where('user_id', $sup->id)->first();
    echo "Supervisor User: {$sup->name} ({$sup->email}) | Employee: " . ($empSup ? $empSup->full_name_am : 'None') . "\n";
}

echo "\n=== OFFICERS & EMPLOYEES IN BOLE / WOREDA 01 ===\n";
$officers = User::role('field_officer')->get();
foreach ($officers as $off) {
    $emp = Employee::where('user_id', $off->id)->first();
    echo "User: {$off->name} ({$off->email}) | SubCity: {$off->sub_city} | Woreda: {$off->woreda} | Employee: " . ($emp ? "{$emp->employee_id} - {$emp->full_name_am}" : 'NO EMPLOYEE RECORD') . "\n";
}

echo "\n=== RECENT SHIFT ASSIGNMENTS ===\n";
$assignments = ShiftAssignment::with(['employee', 'shift'])->latest()->take(5)->get();
foreach ($assignments as $a) {
    echo "ID: {$a->id} | Emp: {$a->employee?->full_name_am} | Shift: {$a->shift?->name} | Block: {$a->block} | Status: {$a->status}\n";
}
