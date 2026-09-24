<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$c = \App\Models\Complaint::find(515);
dump($c?->toArray());
$c2 = \App\Models\Complaint::find(514);
dump($c2?->toArray());
