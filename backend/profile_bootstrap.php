<?php
$t0 = microtime(true);
require 'vendor/autoload.php';
$tAutoload = microtime(true);
echo "1. Autoload: " . number_format(($tAutoload - $t0) * 1000, 2) . " ms\n";

$app = require_once 'bootstrap/app.php';
$tApp = microtime(true);
echo "2. bootstrap/app.php: " . number_format(($tApp - $tAutoload) * 1000, 2) . " ms\n";

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$tKernel = microtime(true);
echo "3. make Kernel: " . number_format(($tKernel - $tApp) * 1000, 2) . " ms\n";

// Break down kernel bootstrap bootstrapper by bootstrapper
$bootstrappers = [
    \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
    \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
    \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
    \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
    \Illuminate\Foundation\Bootstrap\SetRequestForConsole::class,
    \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
    \Illuminate\Foundation\Bootstrap\BootProviders::class,
];

foreach ($bootstrappers as $b) {
    $tb = microtime(true);
    $app->bootstrapWith([$b]);
    echo "   - " . class_basename($b) . ": " . number_format((microtime(true) - $tb) * 1000, 2) . " ms\n";
}

$tTotal = microtime(true);
echo "Total bootstrap: " . number_format(($tTotal - $t0) * 1000, 2) . " ms\n";
