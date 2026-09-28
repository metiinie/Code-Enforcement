<?php

require __DIR__ . '/backend/vendor/autoload.php';
$app = require_once __DIR__ . '/backend/bootstrap/app.php';

$initialRequest = Illuminate\Http\Request::create('/admin', 'GET');
$app->instance('request', $initialRequest);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
if (!$user) {
    echo "Superadmin not found\n";
    exit(1);
}

auth()->login($user);

$urls = [
    '/admin',
    '/admin/complaints',
    '/admin/tips',
    '/admin/users',
    '/admin/roles',
    '/admin/shift-assignments',
    '/admin/violation-records',
    '/admin/site-settings',
];

echo "=== BENCHMARKING FILAMENT ADMIN PAGES FOR SUPERADMIN ===\n";

foreach ($urls as $url) {
    \Illuminate\Support\Facades\DB::flushQueryLog();
    \Illuminate\Support\Facades\DB::enableQueryLog();
    
    $start = microtime(true);
    $request = Illuminate\Http\Request::create($url, 'GET');
    $request->setUserResolver(fn() => $user);
    $request->setLaravelSession($app['session']->driver());
    $app->instance('request', $request);
    
    $response = $kernel->handle($request);
    $duration = (microtime(true) - $start) * 1000;
    
    $queries = \Illuminate\Support\Facades\DB::getQueryLog();
    $queryCount = count($queries);
    $queryTime = array_sum(array_column($queries, 'time'));
    
    echo sprintf(
        "%-30s | Status: %d | Time: %6.1fms | Queries: %3d (%6.1fms DB)\n",
        $url,
        $response->getStatusCode(),
        $duration,
        $queryCount,
        $queryTime
    );
    
    $kernel->terminate($request, $response);
}
