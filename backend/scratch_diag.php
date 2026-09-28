<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "--- DB CONNECTION TEST ---\n";
$start = microtime(true);
try {
    $dbName = DB::connection()->getDatabaseName();
    $connectTime = (microtime(true) - $start) * 1000;
    echo "Connected to database '{$dbName}' in " . round($connectTime, 2) . "ms\n";
} catch (\Throwable $e) {
    echo "DB Connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n--- ROW COUNTS & BASIC STATS ---\n";
$tables = ['users', 'complaints', 'tips', 'violations', 'violation_records', 'sub_cities', 'woredas', 'announcements', 'faqs', 'personal_access_tokens', 'activity_log', 'sessions'];

foreach ($tables as $table) {
    if (Schema::hasTable($table)) {
        $count = DB::table($table)->count();
        echo sprintf("%-25s: %d rows\n", $table, $count);
    } else {
        echo sprintf("%-25s: DOES NOT EXIST\n", $table);
    }
}

echo "\n--- USER AUTH BENCHMARK ---\n";
$start = microtime(true);
$user = App\Models\User::first();
if ($user) {
    echo "Fetched user {$user->email} in " . round((microtime(true) - $start) * 1000, 2) . "ms\n";
    $start = microtime(true);
    $roles = $user->roles;
    echo "Fetched roles (" . $roles->count() . ") in " . round((microtime(true) - $start) * 1000, 2) . "ms\n";
}

echo "\n--- INDEX INSPECTION FOR KEY TABLES ---\n";
foreach (['complaints', 'tips', 'users', 'violation_records'] as $table) {
    if (Schema::hasTable($table)) {
        echo "Indexes on {$table}:\n";
        $indexes = DB::select("SHOW INDEXES FROM {$table}");
        $indexNames = [];
        foreach ($indexes as $idx) {
            $indexNames[$idx->Key_name][] = $idx->Column_name;
        }
        foreach ($indexNames as $name => $cols) {
            echo "  - {$name}: " . implode(', ', $cols) . "\n";
        }
    }
}
