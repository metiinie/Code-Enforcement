<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

$localesToTest = ['en', 'om', 'am'];
foreach ($localesToTest as $targetLocale) {
    $request = \Illuminate\Http\Request::create(
        "/locale/{$targetLocale}?return_url=" . rawurlencode('/admin/users'),
        'GET'
    );
    $response = $kernel->handle($request);
    echo "Testing /locale/{$targetLocale}:\n";
    echo "  Status: " . $response->getStatusCode() . "\n";
    echo "  Location: " . $response->headers->get('Location') . "\n";
    $cookies = $response->headers->getCookies();
    $localeCookie = null;
    foreach ($cookies as $cookie) {
        if ($cookie->getName() === 'locale') {
            $localeCookie = $cookie->getValue();
        }
    }
    echo "  Cookie 'locale': " . ($localeCookie ?? 'none') . "\n";
    echo "  Session 'locale': " . ($request->session()->get('locale') ?? 'none') . "\n\n";
}
