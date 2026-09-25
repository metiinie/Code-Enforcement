<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Employee;
use App\Models\User;
use App\Support\EthiopianDate;
use App\Models\ShiftAssignment;

$user = User::find(367); // Operations Supervisor

// Current query in ShiftAssignmentResource
$query1 = Employee::query()
    ->availableForWork()
    ->orderBy('first_name_am')
    ->whereDoesntHave('shiftAssignments', function ($q) {
        $today = EthiopianDate::todayGregorianInAddisAbaba();
        $q->where('status', 'scheduled')
            ->whereDate('assigned_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);
    });

if ($user && $user->hasRole('supervisor')) {
    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
    $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

    if ($woredaId) {
        $query1->where('woreda_id', $woredaId);
    } elseif ($subCityId) {
        $query1->where('sub_city_id', $subCityId);
    }

    $query1
        ->where('user_id', '!=', $user->id)
        ->whereHas('user', fn ($q) => $q->whereHas('roles', fn ($r) => $r->whereIn('name', ['field_officer', 'officer', 'enforcement_officer'])));
}

echo "Current options count: " . $query1->count() . "\n";

// Now with fixed query matching applySupervisorRosterStaffFilter:
$query2 = Employee::query()
    ->availableForWork()
    ->orderBy('first_name_am')
    ->whereDoesntHave('shiftAssignments', function ($q) {
        $today = EthiopianDate::todayGregorianInAddisAbaba();
        $q->where('status', 'scheduled')
            ->whereDate('assigned_date', '<=', $today)
            ->whereDate('end_date', '>=', $today);
    });

if ($user && $user->hasRole('supervisor')) {
    $geo = \App\Filament\Resources\ShiftAssignmentResource::resolveSupervisorGeography($user);
    $subCityId = $geo['sub_city_id'] ?? null;
    $woredaId = $geo['woreda_id'] ?? null;
    $excludeEmployeeId = $geo['exclude_employee_id'] ?? null;

    if ($woredaId) {
        $query2->where('woreda_id', $woredaId);
    } elseif ($subCityId) {
        $query2->where('sub_city_id', $subCityId);
    }

    if ($excludeEmployeeId) {
        $query2->where('id', '!=', $excludeEmployeeId);
    }

    // Exclude supervisors / admins if they have a user account, but ALLOW employees without user account (or with officer roles)
    $query2->where(function ($q) {
        $q->whereNull('user_id')
            ->orWhere(function ($sq) {
                $sq->whereDoesntHave('user.roles', fn ($r) => $r->whereIn('name', ['admin', 'supervisor']));
            });
    });
}

echo "Fixed options count: " . $query2->count() . "\n";
foreach ($query2->get() as $e) {
    echo "  -> Found: ID {$e->id} | {$e->employee_id} - {$e->first_name_am} {$e->last_name_am}\n";
}
