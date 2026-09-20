<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
auth()->login($user);

Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));

$widgets = [
    \Filament\Widgets\AccountWidget::class,
    \App\Filament\Widgets\AwarenessStatsOverview::class,
    \App\Widgets\CaseManagementWidget::class,
    \App\Filament\Widgets\OfficerActionSummaryWidget::class,
    \App\Filament\Widgets\ViolationHeatmapWidget::class,
    \App\Filament\Widgets\EngagementByTypeChart::class,
    \App\Filament\Widgets\LatestEngagementsWidget::class,
];

echo "Testing Widgets for Super Admin...\n";
foreach ($widgets as $widget) {
    $wName = class_basename($widget);
    try {
        $canView = $widget::canView();
        echo "  - Widget {$wName}::canView() = " . ($canView ? 'TRUE' : 'FALSE') . "\n";
    } catch (\Throwable $e) {
        echo "  [ERROR] Widget {$wName} threw: " . $e->getMessage() . "\n";
    }
}
