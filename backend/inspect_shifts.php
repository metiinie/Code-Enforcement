<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Attendance;
use Carbon\Carbon;

echo "Current Time (Addis Ababa): " . Carbon::now('Africa/Addis_Ababa')->toDateTimeString() . "\n";
echo "=== SHIFTS ===\n";
foreach (Shift::all() as $s) {
    echo "ID: {$s->id} | Name: {$s->name} | Start: {$s->start_time} | End: {$s->end_time} | Active: {$s->is_active}\n";
}

echo "\n=== SHIFT ASSIGNMENTS ===\n";
foreach (ShiftAssignment::with(['shift', 'employee.user'])->get() as $a) {
    $now = Carbon::now('Africa/Addis_Ababa');
    $isWithin = $a->isWithinShift($now) ? 'YES' : 'NO';
    $window = $a->shiftWindowForInstant($now);
    $windowStr = $window ? ($window['start']->toTimeString() . ' - ' . $window['end']->toTimeString()) : 'N/A';
    $empName = $a->employee ? $a->employee->full_name_am : 'None';
    $roles = $a->employee && $a->employee->user ? $a->employee->user->roles->pluck('name')->implode(', ') : 'no-user';
    $att = Attendance::findForShiftAssignmentToday($a);
    $attStr = $att ? "CheckIn: {$att->check_in}, CheckOut: {$att->check_out}" : 'No Attendance Today';

    echo "ID: {$a->id} | Shift: " . ($a->shift ? $a->shift->name : 'N/A') . " | Emp: {$empName} ({$roles}) | Status: {$a->status} | Range: {$a->assigned_date} to {$a->end_date} | WithinShift: {$isWithin} ({$windowStr}) | {$attStr}\n";
}
