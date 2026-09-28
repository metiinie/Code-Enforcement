<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$request = Illuminate\Http\Request::create('/admin/login', 'GET');
$app->instance('request', $request);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

echo "Starting handle...\n";
$start = microtime(true);
$response = $kernel->handle($request);
$elapsed = (microtime(true) - $start) * 1000;

echo "Finished handle in " . round($elapsed, 2) . "ms\n";
echo "Status: " . $response->getStatusCode() . "\n";
echo "Content length: " . strlen($response->getContent()) . "\n";
