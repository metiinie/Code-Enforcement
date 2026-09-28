<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$request = Illuminate\Http\Request::create('/', 'GET');
$app->instance('request', $request);

$bootstrappers = [
    \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
    \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
    \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
    \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
    \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
    \Illuminate\Foundation\Bootstrap\BootProviders::class,
];

echo "=== PROFILING LARAVEL BOOTSTRAPPERS ===\n";

foreach ($bootstrappers as $bootstrapper) {
    $t = microtime(true);
    $app->bootstrapWith([$bootstrapper]);
    $dur = (microtime(true) - $t) * 1000;
    $shortName = basename(str_replace('\\', '/', $bootstrapper));
    echo sprintf("%-30s: %6.1fms\n", $shortName, $dur);
}
