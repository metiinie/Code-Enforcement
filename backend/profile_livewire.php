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

$provider = $app->getProvider(\Livewire\LivewireServiceProvider::class);
$reflection = new ReflectionClass($provider);

$t0 = microtime(true);
$mConfig = $reflection->getMethod('bootConfig');
$mConfig->setAccessible(true);
$mConfig->invoke($provider);
echo "bootConfig: " . number_format((microtime(true) - $t0) * 1000, 2) . " ms\n";

$t1 = microtime(true);
$mMech = $reflection->getMethod('bootMechanisms');
$mMech->setAccessible(true);
$mMech->invoke($provider);
echo "bootMechanisms: " . number_format((microtime(true) - $t1) * 1000, 2) . " ms\n";

$t2 = microtime(true);
$mFeat = $reflection->getMethod('bootFeatures');
$mFeat->setAccessible(true);
$mFeat->invoke($provider);
echo "bootFeatures: " . number_format((microtime(true) - $t2) * 1000, 2) . " ms\n";
