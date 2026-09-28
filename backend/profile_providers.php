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
];

foreach ($bootstrappers as $bootstrapper) {
    $app->bootstrapWith([$bootstrapper]);
}

echo "=== MEASURING INDIVIDUAL PROVIDER BOOT TIMES ===\n";

$reflection = new ReflectionClass($app);
$property = $reflection->getProperty('serviceProviders');
$property->setAccessible(true);
$providers = $property->getValue($app);

$timings = [];
foreach ($providers as $provider) {
    $class = get_class($provider);
    $start = microtime(true);
    if (method_exists($provider, 'boot')) {
        $app->call([$provider, 'boot']);
    }
    $timings[$class] = (microtime(true) - $start) * 1000;
}

arsort($timings);

foreach ($timings as $class => $ms) {
    if ($ms > 1.0) {
        echo sprintf("%-60s: %6.1fms\n", $class, $ms);
    }
}
