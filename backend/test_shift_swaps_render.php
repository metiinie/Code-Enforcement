<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::find(367);
auth()->login($user);

$request = \Illuminate\Http\Request::create('/admin/shift-swaps', 'GET');
$response = $app->handle($request);

echo "Status Code: " . $response->getStatusCode() . "\n";
if ($response->getStatusCode() !== 200) {
    echo "Content snippet: " . substr($response->getContent(), 0, 500) . "\n";
} else {
    echo "Successfully rendered /admin/shift-swaps!\n";
}
