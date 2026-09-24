<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$users = \App\Models\User::all();
foreach ($users as $user) {
    auth()->login($user);
    $roles = $user->roles->pluck('name')->join(', ');
    $query = \App\Filament\Resources\ComplaintResource::getEloquentQuery();
    $count = $query->count();
    $canView = \App\Filament\Resources\ComplaintResource::canViewAny();
    $pendingBadge = \App\Filament\Resources\ComplaintResource::getNavigationBadge();

    echo "User: {$user->name} ({$user->email}) [Roles: {$roles}]\n";
    echo "  canViewAny: " . ($canView ? 'YES' : 'NO') . "\n";
    echo "  ComplaintResource query count: {$count}\n";
    echo "  Badge: " . ($pendingBadge ?? 'none') . "\n";

    // Check CaseManagementWidget query
    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
    $complaintsQuery = \App\Models\Complaint::query();
    if ($user->hasRole('supervisor')) {
        $complaintsQuery->whereHas('assignedTo', function ($q) use ($subCityId) {
            $q->where('sub_city_id', $subCityId);
        });
    }
    echo "  CaseManagementWidget pending count: " . (clone $complaintsQuery)->where('status', 'pending')->count() . "\n";
    echo "--------------------------------------------------------\n";
}
