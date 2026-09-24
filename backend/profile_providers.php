<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$app->bootstrapWith([
    \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
    \Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
    \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
    \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
    \Illuminate\Foundation\Bootstrap\SetRequestForConsole::class,
    \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
]);

// Now inspect and boot providers one by one
$reflection = new ReflectionClass($app);
$property = $reflection->getProperty('serviceProviders');
$property->setAccessible(true);
$providers = $property->getValue($app);

echo "Profiling individual Provider boot() times:\n";
foreach ($providers as $provider) {
    $class = get_class($provider);
    $t = microtime(true);
    if (method_exists($provider, 'boot')) {
        $app->call([$provider, 'boot']);
    }
    $ms = (microtime(true) - $t) * 1000;
    if ($ms > 10) {
        echo sprintf("  -> %-50s: %8.2f ms\n", $class, $ms);
    }
}
