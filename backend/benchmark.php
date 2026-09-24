<?php
require 'vendor/autoload.php';
$start = microtime(true);
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Bootstrap time: " . number_format((microtime(true) - $start) * 1000, 2) . " ms\n";

\Illuminate\Support\Facades\DB::enableQueryLog();

$user = \App\Models\User::where('email', 'admin@gmail.com')->first();
auth()->login($user);

// Benchmark 1: Filament Navigation building
$t0 = microtime(true);
$panel = \Filament\Facades\Filament::getCurrentPanel();
if (!$panel) {
    \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
}
$nav = \Filament\Facades\Filament::getNavigation();
echo "Filament getNavigation() time: " . number_format((microtime(true) - $t0) * 1000, 2) . " ms\n";
echo "DB Queries for getNavigation(): " . count(\Illuminate\Support\Facades\DB::getQueryLog()) . "\n";

// Benchmark 2: CaseManagementWidget getCounts
\Illuminate\Support\Facades\DB::flushQueryLog();
$t1 = microtime(true);
$widget = new \App\Widgets\CaseManagementWidget();
$reflection = new ReflectionClass($widget);
$method = $reflection->getMethod('getCounts');
$method->setAccessible(true);
$counts = $method->invoke($widget);
echo "CaseManagementWidget getCounts() time: " . number_format((microtime(true) - $t1) * 1000, 2) . " ms\n";
echo "DB Queries for CaseManagementWidget: " . count(\Illuminate\Support\Facades\DB::getQueryLog()) . "\n";

// Benchmark 3: ComplaintResource getEloquentQuery count
\Illuminate\Support\Facades\DB::flushQueryLog();
$t2 = microtime(true);
$count = \App\Filament\Resources\ComplaintResource::getEloquentQuery()->count();
echo "ComplaintResource query time: " . number_format((microtime(true) - $t2) * 1000, 2) . " ms\n";
echo "DB Queries for ComplaintResource: " . count(\Illuminate\Support\Facades\DB::getQueryLog()) . "\n";

// Benchmark 4: Bcrypt Hash::check
$t3 = microtime(true);
\Illuminate\Support\Facades\Hash::check('password', $user->password);
echo "Hash::check time: " . number_format((microtime(true) - $t3) * 1000, 2) . " ms\n";
