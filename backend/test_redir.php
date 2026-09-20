<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$r2 = app('router')->getRoutes()->getByName('language.switch');
$action = $r2->getAction('uses');
$rf = new ReflectionFunction($action);
echo "File: " . $rf->getFileName() . " : " . $rf->getStartLine() . PHP_EOL;
