<?php

$start = microtime(true);

require 'vendor/autoload.php';
$tAutoload = microtime(true);

$app = require_once 'bootstrap/app.php';
$tApp = microtime(true);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::create('/admin/login', 'GET');
$tKernel = microtime(true);

$response = $kernel->handle($request);
$tHandle = microtime(true);

echo "Autoload: " . round(($tAutoload - $start) * 1000, 2) . "ms\n";
echo "Bootstrap App: " . round(($tApp - $tAutoload) * 1000, 2) . "ms\n";
echo "Make Kernel & Request: " . round(($tKernel - $tApp) * 1000, 2) . "ms\n";
echo "Kernel Handle: " . round(($tHandle - $tKernel) * 1000, 2) . "ms\n";
echo "Total Time: " . round(($tHandle - $start) * 1000, 2) . "ms\n";
echo "Response status: " . $response->getStatusCode() . "\n";
