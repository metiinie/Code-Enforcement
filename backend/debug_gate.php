<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
auth()->login($user);

Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
    return $user->hasRole('super_admin') ? true : null;
});

echo "With Gate::before:\n";
echo "LeaveRequest viewAny: " . (App\Filament\Resources\LeaveRequestResource::canViewAny() ? 'YES' : 'NO') . "\n";
echo "ActionType create: " . (App\Filament\Resources\ActionTypeResource::canCreate() ? 'YES' : 'NO') . "\n";
echo "PenaltySchedule create: " . (App\Filament\Resources\PenaltyScheduleResource::canCreate() ? 'YES' : 'NO') . "\n";
echo "PenaltyType create: " . (App\Filament\Resources\PenaltyTypeResource::canCreate() ? 'YES' : 'NO') . "\n";
