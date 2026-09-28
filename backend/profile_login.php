<?php

$t0 = microtime(true);
require __DIR__ . '/vendor/autoload.php';
$t1 = microtime(true);
$app = require_once __DIR__ . '/bootstrap/app.php';
$t2 = microtime(true);

$request = Illuminate\Http\Request::create('/admin/login', 'GET');
$app->instance('request', $request);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$t3 = microtime(true);

$kernel->bootstrap();
$t4 = microtime(true);

\Illuminate\Support\Facades\DB::enableQueryLog();

$response = $kernel->handle($request);
$t5 = microtime(true);

$queries = \Illuminate\Support\Facades\DB::getQueryLog();

echo sprintf("Composer autoload:    %6.1fms\n", ($t1 - $t0) * 1000);
echo sprintf("Bootstrap app.php:    %6.1fms\n", ($t2 - $t1) * 1000);
echo sprintf("Kernel make:          %6.1fms\n", ($t3 - $t2) * 1000);
echo sprintf("Kernel bootstrap():   %6.1fms\n", ($t4 - $t3) * 1000);
echo sprintf("Kernel handle():      %6.1fms\n", ($t5 - $t4) * 1000);
echo sprintf("Total DB Queries:     %d queries (%6.1fms)\n", count($queries), array_sum(array_column($queries, 'time')));
foreach ($queries as $q) {
    echo "  DB [{$q['time']}ms]: {$q['query']}\n";
}
