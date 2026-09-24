<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach(\App\Models\SubCity::all() as $s) {
    echo "SubCity ID {$s->id}: {$s->name_en} / {$s->name_am}\n";
}
