<?php

require 'c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/vendor/autoload.php';
$app = require_once 'c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

$report = [
    'timestamp' => date('Y-m-d H:i:s'),
    'auth_breakdown' => [],
    'navigation' => [],
    'top_slowest_queries' => [],
    'top_frequent_queries' => [],
    'duplicate_queries' => [],
    'n_plus_one_suspects' => [],
];

// 1. AUTHENTICATION BREAKDOWN
echo "=== PROFILING AUTHENTICATION ===\n";

// GET /admin/login
$session = $app->make('session')->driver();
$session->flush();
$session->regenerateToken();

$req = Illuminate\Http\Request::create('/admin/login', 'GET');
$req->setLaravelSession($session);
DB::flushQueryLog();
DB::enableQueryLog();
$t0 = microtime(true);
$m0 = memory_get_usage(true);
$resp = $kernel->handle($req);
$loginGetTime = (microtime(true) - $t0) * 1000;
$loginGetMem = (memory_get_usage(true) - $m0) / (1024 * 1024);
$loginGetQueries = DB::getQueryLog();

$report['auth_breakdown']['GET_login'] = [
    'status' => $resp->getStatusCode(),
    'time_ms' => round($loginGetTime, 2),
    'query_count' => count($loginGetQueries),
    'query_time_ms' => round(array_sum(array_column($loginGetQueries, 'time')), 2),
    'response_size_kb' => round(strlen($resp->getContent()) / 1024, 2),
    'memory_mb' => round($loginGetMem, 2),
];

// Bcrypt Hashing Cost & Multi-attempt simulation
$adminUser = User::where('email', 'admin@gmail.com')->first();
$bcryptT0 = microtime(true);
$pwdCheck = Hash::check('password', $adminUser->password);
$singleBcryptMs = (microtime(true) - $bcryptT0) * 1000;

// Spatie Role & Permission Load Time
DB::flushQueryLog();
DB::enableQueryLog();
$permT0 = microtime(true);
// Unset loaded relations to measure raw load
$adminUser->unsetRelation('roles');
$adminUser->unsetRelation('permissions');
$roles = $adminUser->getRoleNames();
$permissions = $adminUser->getAllPermissions();
$permTimeMs = (microtime(true) - $permT0) * 1000;
$permQueries = DB::getQueryLog();

$report['auth_breakdown']['credential_verification'] = [
    'single_bcrypt_ms' => round($singleBcryptMs, 2),
    'worst_case_fallback_bcrypt_ms' => round($singleBcryptMs * 5, 2),
    'permission_load_ms' => round($permTimeMs, 2),
    'permission_query_count' => count($permQueries),
    'roles_count' => count($roles),
    'permissions_count' => count($permissions),
];

echo "Bcrypt check: " . round($singleBcryptMs, 2) . " ms\n";
echo "Permissions load: " . round($permTimeMs, 2) . " ms (" . count($permQueries) . " queries)\n";

// 2. FILAMENT NAVIGATION
echo "=== PROFILING FILAMENT NAVIGATION ===\n";

$pages = [
    'Dashboard' => '/admin',
    'Users' => '/admin/users',
    'Departments' => '/admin/departments',
    'Complaints' => '/admin/complaints',
    'Tips' => '/admin/tips',
    'Violations' => '/admin/violation-records',
    'Violators' => '/admin/violators',
    'Attendance' => '/admin/attendances',
    'Shifts' => '/admin/shifts',
    'Shift Assignments' => '/admin/shift-assignments',
    'Reports' => '/admin/incident-reports',
    'Settings' => '/admin/manage-settings',
];

$allQueriesCollected = [];

foreach ($pages as $title => $uri) {
    echo "Profiling {$title} ({$uri})...\n";
    // Cold load
    $session = $app->make('session')->driver();
    $session->flush();
    $session->regenerateToken();
    $user = User::where('email', 'admin@gmail.com')->first();
    Auth::login($user);
    $session->put(Auth::getName(), $user->getAuthIdentifier());

    DB::flushQueryLog();
    DB::enableQueryLog();

    $req = Illuminate\Http\Request::create($uri, 'GET');
    $req->setLaravelSession($session);
    $req->cookies->set($session->getName(), $session->getId());

    $t0 = microtime(true);
    $m0 = memory_get_usage(true);
    $resp = $kernel->handle($req);
    $totalMs = (microtime(true) - $t0) * 1000;
    $memMb = (memory_get_usage(true) - $m0) / (1024 * 1024);

    $queries = DB::getQueryLog();
    $qCount = count($queries);
    $qTime = array_sum(array_column($queries, 'time'));

    // Check duplicate queries
    $pageQueryCounts = [];
    $pageDuplicates = 0;
    $slowestQuery = ['query' => 'None', 'time' => 0];

    foreach ($queries as $q) {
        $sql = $q['query'];
        $bindingsKey = json_encode($q['bindings']);
        $sig = $sql . ' | ' . $bindingsKey;

        if (isset($pageQueryCounts[$sig])) {
            $pageDuplicates++;
        } else {
            $pageQueryCounts[$sig] = 0;
        }
        $pageQueryCounts[$sig]++;

        if ($q['time'] > $slowestQuery['time']) {
            $slowestQuery = $q;
        }

        // Global collection
        $allQueriesCollected[] = [
            'page' => $title,
            'query' => $sql,
            'bindings' => $q['bindings'],
            'time' => $q['time'],
        ];
    }

    $report['navigation'][$title] = [
        'uri' => $uri,
        'status' => $resp->getStatusCode(),
        'total_time_ms' => round($totalMs, 2),
        'sql_time_ms' => round($qTime, 2),
        'sql_query_count' => $qCount,
        'duplicate_queries' => $pageDuplicates,
        'slowest_query_ms' => round($slowestQuery['time'], 2),
        'slowest_query_sql' => substr($slowestQuery['query'], 0, 150),
        'response_size_kb' => round(strlen($resp->getContent()) / 1024, 2),
        'memory_mb' => round($memMb, 2),
    ];
}

// 3. AGGREGATE QUERY ANALYSIS
echo "=== ANALYZING ALL COLLECTED QUERIES ===\n";

// Top slowest queries
usort($allQueriesCollected, function($a, $b) {
    return $b['time'] <=> $a['time'];
});
$report['top_slowest_queries'] = array_slice(array_map(function($q) {
    return [
        'page' => $q['page'],
        'time_ms' => round($q['time'], 2),
        'query' => substr($q['query'], 0, 200),
        'bindings' => json_encode($q['bindings']),
    ];
}, $allQueriesCollected), 0, 10);

// Top frequent queries
$queryFreq = [];
foreach ($allQueriesCollected as $q) {
    $sig = $q['query'];
    if (!isset($queryFreq[$sig])) {
        $queryFreq[$sig] = [
            'query' => $sig,
            'count' => 0,
            'total_time' => 0,
            'pages' => [],
        ];
    }
    $queryFreq[$sig]['count']++;
    $queryFreq[$sig]['total_time'] += $q['time'];
    if (!in_array($q['page'], $queryFreq[$sig]['pages'])) {
        $queryFreq[$sig]['pages'][] = $q['page'];
    }
}

usort($queryFreq, function($a, $b) {
    return $b['count'] <=> $a['count'];
});
$report['top_frequent_queries'] = array_slice(array_map(function($q) {
    return [
        'count' => $q['count'],
        'total_time_ms' => round($q['total_time'], 2),
        'pages' => implode(', ', $q['pages']),
        'query' => substr($q['query'], 0, 200),
    ];
}, $queryFreq), 0, 10);

// Duplicate queries per page
$report['duplicate_queries'] = array_values(array_filter($queryFreq, function($item) {
    return $item['count'] > 3;
}));

file_put_contents(
    'C:/Users/hp/.gemini/antigravity-ide/brain/86eebc86-0710-4e85-8b0f-cc91dd3568c5/scratch/performance_baseline_report.json',
    json_encode($report, JSON_PRETTY_PRINT)
);

echo "Report generated successfully at performance_baseline_report.json\n";
