<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'sanctum/csrf-cookie',
        ]);
        $middleware->api(append: [
            \App\Http\Middleware\ApiPerformanceTelemetry::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\CheckMaintenanceMode::class,
            \App\Http\Middleware\SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Database\QueryException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                $msg = $e->getMessage();
                $isDuplicate = str_contains($msg, '1062 Duplicate entry')
                    || str_contains($msg, 'Integrity constraint violation: 1062')
                    || str_contains($msg, 'UNIQUE constraint failed');

                if ($isDuplicate) {
                    return response()->json([
                        'success' => false,
                        'error_code' => 'DUPLICATE_SUBMISSION',
                        'message' => 'ተመሳሳይ መረጃ ቀደም ሲል ተመዝግቧል (የተባዛ መረጃ)። / A duplicate entry already exists in the system.',
                        'errors' => [
                            'duplicate' => ['ተመሳሳይ መረጃ ቀደም ሲል ተመዝግቧል (የተባዛ መረጃ)። / A duplicate entry already exists in the system.'],
                        ],
                    ], 409);
                }

                \Illuminate\Support\Facades\Log::error('API Database Exception: ' . $msg);

                return response()->json([
                    'success' => false,
                    'error_code' => 'DATABASE_ERROR',
                    'message' => 'የውሂብ ጎታ ስህተት አጋጥሟል። እባክዎ ጥቂት ቆይተው እንደገና ይሞክሩ። / A database error occurred. Please try again.',
                ], 500);
            }
        });
    })->create();

$app->useLangPath(base_path('lang'));

return $app;
