<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$user = \App\Models\User::where('email', 'admin@gmail.com')->first();
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::create('/admin/complaints', 'GET')
);

echo "Status: " . $response->getStatusCode() . "\n";
// Now authenticate as admin
$response = $app->make(\Illuminate\Contracts\Http\Kernel::class)->handle(
    $request = \Illuminate\Http\Request::create('/admin/complaints', 'GET')
);

echo "Testing via actingAs in feature test style:\n";
