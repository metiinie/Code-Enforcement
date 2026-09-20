<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
if ($user) {
    auth()->login($user);
}

Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));

echo "Current app locale: " . app()->getLocale() . PHP_EOL;

$nav = Filament\Facades\Filament::getNavigation();
foreach ($nav as $group) {
    $label = $group->getLabel() ?: '(No Group)';
    echo "\n=== GROUP: {$label} ===\n";
    foreach ($group->getItems() as $item) {
        echo "  - " . $item->getLabel() . " [URL: " . $item->getUrl() . "]\n";
    }
}
