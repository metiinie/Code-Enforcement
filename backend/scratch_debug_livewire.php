<?php
$t0 = microtime(true);
require 'vendor/autoload.php';
$tAutoload = microtime(true);

$app = require_once 'bootstrap/app.php';
$tApp = microtime(true);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$tKernel = microtime(true);

$request = Illuminate\Http\Request::create('/admin/login', 'GET');
$response = $kernel->handle($request);
$tHandle = microtime(true);

echo "=== Post-Optimization Full Benchmark ===\n";
echo "Autoload:       " . number_format(($tAutoload - $t0) * 1000, 1) . " ms\n";
echo "App create:     " . number_format(($tApp - $tAutoload) * 1000, 1) . " ms\n";
echo "Kernel make:    " . number_format(($tKernel - $tApp) * 1000, 1) . " ms\n";
echo "Handle request: " . number_format(($tHandle - $tKernel) * 1000, 1) . " ms\n";
echo "TOTAL:          " . number_format(($tHandle - $t0) * 1000, 1) . " ms\n";
echo "Response code:  " . $response->getStatusCode() . "\n";
echo "Memory peak:    " . number_format(memory_get_peak_usage(true) / 1024 / 1024, 1) . " MB\n";
