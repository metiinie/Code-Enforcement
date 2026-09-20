<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
auth()->login($user);

Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
$panel = Filament\Facades\Filament::getCurrentPanel();
$resources = $panel->getResources();

echo "Testing Resource Edit and View pages with actual records...\n";

$errors = [];
$success = 0;

foreach ($resources as $resource) {
    $resName = class_basename($resource);
    $modelClass = $resource::getModel();
    $record = null;
    if ($modelClass && class_exists($modelClass)) {
        try {
            $record = $modelClass::first();
        } catch (\Throwable $e) {
            echo "  [WARN] Could not query {$modelClass}: " . $e->getMessage() . "\n";
        }
    }

    $resPages = $resource::getPages();
    foreach ($resPages as $key => $pageRegistration) {
        if ($key === 'index' || $key === 'create') {
            continue; // Already checked
        }

        if (!$record) {
            echo "  [SKIP] {$resName} [{$key}] - No record exists in database\n";
            continue;
        }

        try {
            $routeUrl = $resource::getUrl($key, ['record' => $record]);
            $parsedUrl = parse_url($routeUrl, PHP_URL_PATH);

            $request = Illuminate\Http\Request::create($parsedUrl, 'GET');
            $request->setUserResolver(fn() => $user);

            $response = $app->handle($request);
            $status = $response->getStatusCode();

            if ($status >= 400) {
                echo "  [FAIL] HTTP {$status} for {$resName} [{$key}] ({$parsedUrl})\n";
                $content = $response->getContent();
                if (preg_match('/<title>(.*?)<\/title>/s', $content, $m)) {
                    echo "    Title: " . trim($m[1]) . "\n";
                }
                $errors[] = "{$resName} [{$key}] ({$parsedUrl}) returned HTTP {$status}";
            } else {
                echo "  [OK] HTTP {$status} for {$resName} [{$key}]\n";
                $success++;
            }
        } catch (\Throwable $e) {
            echo "  [ERROR] {$resName} [{$key}]: " . $e->getMessage() . "\n";
            $errors[] = "{$resName} [{$key}] error: " . $e->getMessage();
        }
    }
}

echo "\n==================== EDIT/VIEW SUMMARY ====================\n";
echo "Successful: {$success}\n";
echo "Errors / Failures: " . count($errors) . "\n";
foreach ($errors as $err) {
    echo "  * {$err}\n";
}
