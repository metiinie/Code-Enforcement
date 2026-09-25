<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\ShiftAssignment;
use App\Filament\Resources\ShiftAssignmentResource;
use Illuminate\Support\Facades\Auth;

$user = User::where('email', 'supervisor@gmail.com')->first();
Auth::login($user);

$record = ShiftAssignment::find(9);
echo "Record 9: {$record->employee?->full_name_am}, status: {$record->status}\n";

// Let's test the closures of each action
$actions = [
    'assign' => fn($r) => (bool) Auth::user() && Auth::user()->hasRole('supervisor') && Auth::user()->can('assign_shifts') && $r->status === 'unassigned',
    'reshift' => fn($r) => (bool) Auth::user() && Auth::user()->hasRole('supervisor') && Auth::user()->can('assign_shifts') && $r->status === 'assigned' && $r->id > 0,
    'readiness_check' => fn($r) => (bool) Auth::user() && (Auth::user()->hasAnyRole(['supervisor', 'admin', 'super_admin']) || Auth::user()->can('manage_attendance') || Auth::user()->can('assign_shifts')) && in_array($r->status, ['assigned', 'scheduled']) && (int) $r->id > 0,
    'check_in_normal' => function($r) {
        $u = Auth::user();
        if (!$u || !$u->can('manage_attendance') || $r->status === 'unassigned' || $r->id <= 0) return false;
        if (!$r->isWithinShift(\Illuminate\Support\Carbon::now('Africa/Addis_Ababa')) || $r->status !== 'scheduled') return false;
        $att = \App\Models\Attendance::findForShiftAssignmentToday($r);
        if ($att && $att->check_in) return false;
        $now = \Illuminate\Support\Carbon::now('Africa/Addis_Ababa');
        $w = $r->shiftWindowForInstant($now);
        if (!$w) return false;
        $graceEnd = $w['start']->copy()->addMinutes(\App\Models\Attendance::GRACE_MINUTES);
        return !$now->greaterThan($graceEnd);
    },
    'check_in_late' => function($r) {
        $u = Auth::user();
        if (!$u || !$u->can('manage_attendance') || $r->status === 'unassigned' || $r->id <= 0) return false;
        if (!$r->isWithinShift(\Illuminate\Support\Carbon::now('Africa/Addis_Ababa')) || $r->status !== 'scheduled') return false;
        $att = \App\Models\Attendance::findForShiftAssignmentToday($r);
        if ($att && $att->check_in) return false;
        $now = \Illuminate\Support\Carbon::now('Africa/Addis_Ababa');
        $w = $r->shiftWindowForInstant($now);
        if (!$w) return false;
        $graceEnd = $w['start']->copy()->addMinutes(\App\Models\Attendance::GRACE_MINUTES);
        return $now->greaterThan($graceEnd);
    },
    'check_out_normal' => function($r) {
        $u = Auth::user();
        if (!$u || !$u->can('manage_attendance') || $r->status === 'unassigned' || $r->id <= 0) return false;
        $now = \Illuminate\Support\Carbon::now('Africa/Addis_Ababa');
        if (!$r->isWithinShift($now) || $r->status !== 'scheduled') return false;
        $att = \App\Models\Attendance::findForShiftAssignmentToday($r);
        return ($att && $att->check_in && !$att->check_out);
    }
];

foreach ($actions as $name => $fn) {
    echo "Action {$name}: " . ($fn($record) ? 'VISIBLE' : 'HIDDEN') . "\n";
}
