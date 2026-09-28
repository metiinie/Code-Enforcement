<?php

require __DIR__ . '/backend/vendor/autoload.php';
$app = require_once __DIR__ . '/backend/bootstrap/app.php';

$url = '/admin/complaints';
$request = Illuminate\Http\Request::create($url, 'GET');
$app->instance('request', $request);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
auth()->login($user);

$request->setUserResolver(fn() => $user);
$request->setLaravelSession($app['session']->driver());

\Illuminate\Support\Facades\DB::enableQueryLog();

$start = microtime(true);
$response = $kernel->handle($request);
$duration = (microtime(true) - $start) * 1000;

echo "Duration: " . round($duration, 2) . "ms\n";
echo "Status: " . $response->getStatusCode() . "\n";
$queries = \Illuminate\Support\Facades\DB::getQueryLog();
echo "Queries: " . count($queries) . "\n";
foreach ($queries as $q) {
    echo "  [{$q['time']}ms] {$q['query']}\n";
}
