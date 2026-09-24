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

$reflection = new ReflectionClass(\Livewire\LivewireServiceProvider::class);
echo "File: " . $reflection->getFileName() . "\n";
echo "Boot method start line: " . $reflection->getMethod('boot')->getStartLine() . "\n";
echo "Boot method end line: " . $reflection->getMethod('boot')->getEndLine() . "\n";
