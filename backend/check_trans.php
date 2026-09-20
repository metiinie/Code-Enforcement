<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$app->useLangPath(base_path('lang'));

echo "With base_path('lang'):\n";
echo "Translating 'Awareness Management': '" . __('Awareness Management') . "'\n";
echo "Translating 'Campaigns': '" . __('Campaigns') . "'\n";
