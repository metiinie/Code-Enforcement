<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
auth()->login($user);

echo "User: " . $user->name . " (Roles: " . implode(', ', $user->roles->pluck('name')->toArray()) . ")\n";

echo "1. LeaveRequestResource::canViewAny(): " . (App\Filament\Resources\LeaveRequestResource::canViewAny() ? 'TRUE' : 'FALSE') . "\n";
$leavePolicy = Illuminate\Support\Facades\Gate::getPolicyFor(App\Models\LeaveRequest::class);
echo "   Policy for LeaveRequest: " . ($leavePolicy ? get_class($leavePolicy) : 'none') . "\n";

echo "2. SiteSettingResource::canViewAny(): " . (App\Filament\Resources\SiteSettingResource::canViewAny() ? 'TRUE' : 'FALSE') . "\n";

echo "3. ActionTypeResource::canCreate(): " . (App\Filament\Resources\ActionTypeResource::canCreate() ? 'TRUE' : 'FALSE') . "\n";
$actionTypePolicy = Illuminate\Support\Facades\Gate::getPolicyFor(App\Models\ActionType::class);
echo "   Policy for ActionType: " . ($actionTypePolicy ? get_class($actionTypePolicy) : 'none') . "\n";

echo "4. AwarenessEngagementResource::canCreate(): " . (App\Filament\Resources\AwarenessEngagementResource::canCreate() ? 'TRUE' : 'FALSE') . "\n";

echo "5. PenaltyScheduleResource::canCreate(): " . (App\Filament\Resources\PenaltyScheduleResource::canCreate() ? 'TRUE' : 'FALSE') . "\n";
$penaltySchedulePolicy = Illuminate\Support\Facades\Gate::getPolicyFor(App\Models\PenaltySchedule::class);
echo "   Policy for PenaltySchedule: " . ($penaltySchedulePolicy ? get_class($penaltySchedulePolicy) : 'none') . "\n";

echo "6. PenaltyTypeResource::canCreate(): " . (App\Filament\Resources\PenaltyTypeResource::canCreate() ? 'TRUE' : 'FALSE') . "\n";
$penaltyTypePolicy = Illuminate\Support\Facades\Gate::getPolicyFor(App\Models\PenaltyType::class);
echo "   Policy for PenaltyType: " . ($penaltyTypePolicy ? get_class($penaltyTypePolicy) : 'none') . "\n";

echo "7. ManageSettings canAccess: ";
try {
    $canAccess = App\Filament\Pages\ManageSettings::canAccess();
    echo ($canAccess ? 'TRUE' : 'FALSE') . "\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "8. EmployeeProfilePage canAccess: ";
try {
    $canAccess = App\Filament\Pages\EmployeeProfilePage::canAccess();
    echo ($canAccess ? 'TRUE' : 'FALSE') . "\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
