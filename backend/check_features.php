<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('email', 'superadmin@gmail.com')->first();
if (!$user) {
    echo "Superadmin user not found!\n";
    exit(1);
}
auth()->login($user);

Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));

$panel = Filament\Facades\Filament::getCurrentPanel();
$resources = $panel->getResources();
$pages = $panel->getPages();

echo "Testing Super Admin Access across all Resources and Pages...\n";
echo "Total resources: " . count($resources) . "\n";
echo "Total pages: " . count($pages) . "\n\n";

$errors = [];
$success = 0;

foreach ($resources as $resource) {
    $resName = class_basename($resource);
    echo "--- Checking Resource: {$resName} ---\n";

    // 1. Check canViewAny
    try {
        $canViewAny = $resource::canViewAny();
        if (!$canViewAny) {
            echo "  [WARN] canViewAny is FALSE for Super Admin!\n";
            $errors[] = "{$resName}::canViewAny is FALSE";
        }
    } catch (\Throwable $e) {
        echo "  [ERROR] canViewAny threw: " . $e->getMessage() . "\n";
        $errors[] = "{$resName}::canViewAny error: " . $e->getMessage();
    }

    // 2. Check getPages and resolve routes
    try {
        $resPages = $resource::getPages();
        foreach ($resPages as $key => $pageRegistration) {
            $pageClass = $pageRegistration->getPage();
            echo "  - Page [{$key}]: {$pageClass}\n";
            
            // Try to instantiate or run mount/render checks if possible
            // Let's do a mock request via Laravel HTTP Kernel for the route
            $routeUrl = $resource::getUrl($key);
            $parsedUrl = parse_url($routeUrl, PHP_URL_PATH);
            
            $request = Illuminate\Http\Request::create($parsedUrl, 'GET');
            $request->setUserResolver(fn() => $user);
            
            $response = $app->handle($request);
            $status = $response->getStatusCode();
            
            if ($status >= 400) {
                echo "    [FAIL] HTTP {$status} for {$parsedUrl}\n";
                $content = $response->getContent();
                // extract exception message if in debug
                if (preg_match('/<title>(.*?)<\/title>/s', $content, $m)) {
                    echo "      Title: " . trim($m[1]) . "\n";
                }
                $errors[] = "{$resName} [{$key}] ({$parsedUrl}) returned HTTP {$status}";
            } else {
                echo "    [OK] HTTP {$status}\n";
                $success++;
            }
        }
    } catch (\Throwable $e) {
        echo "  [ERROR] in resource pages: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
        $errors[] = "{$resName} getPages error: " . $e->getMessage();
    }
}

foreach ($pages as $page) {
    $pageName = class_basename($page);
    echo "--- Checking Page: {$pageName} ---\n";
    try {
        $routeUrl = $page::getUrl();
        $parsedUrl = parse_url($routeUrl, PHP_URL_PATH);
        
        $request = Illuminate\Http\Request::create($parsedUrl, 'GET');
        $request->setUserResolver(fn() => $user);
        
        $response = $app->handle($request);
        $status = $response->getStatusCode();
        
        if ($status >= 400) {
            echo "  [FAIL] HTTP {$status} for {$parsedUrl}\n";
            $content = $response->getContent();
            if (preg_match('/<title>(.*?)<\/title>/s', $content, $m)) {
                echo "    Title: " . trim($m[1]) . "\n";
            }
            $errors[] = "Page {$pageName} ({$parsedUrl}) returned HTTP {$status}";
        } else {
            echo "  [OK] HTTP {$status}\n";
            $success++;
        }
    } catch (\Throwable $e) {
        echo "  [ERROR] Page error: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine() . "\n";
        $errors[] = "Page {$pageName} error: " . $e->getMessage();
    }
}

echo "\n==================== SUMMARY ====================\n";
echo "Successful page renders: {$success}\n";
echo "Errors / Failures: " . count($errors) . "\n";
foreach ($errors as $err) {
    echo "  * {$err}\n";
}
