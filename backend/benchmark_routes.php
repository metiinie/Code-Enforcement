<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::role('super_admin')->first();

$urls = [
    '/admin',
    '/locale/en?return_url=%2Fadmin',
    '/admin/shifts',
    '/admin/shift-assignments',
    '/admin/attendances',
    '/admin/shift-swaps',
    '/admin/leave-requests',
    '/admin/shift-reports'
];

foreach ($urls as $url) {
    $t0 = microtime(true);
    $request = Illuminate\Http\Request::create($url, 'GET');
    $request->setUserResolver(fn() => $user);

    $session = $app->make('session')->driver();
    $session->setId('test-session');
    $session->start();
    $session->put('login_web_59ba36addc2b2f9401580f014c7f58ea4e30989d', $user->id);
    $request->setLaravelSession($session);

    $response = $kernel->handle($request);
    $duration = round((microtime(true) - $t0) * 1000, 2);
    echo $url . ' -> Status: ' . $response->getStatusCode() . ' in ' . $duration . "ms\n";
    $kernel->terminate($request, $response);
}
