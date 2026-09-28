<?php

namespace App\Services\Observability;

use App\Services\Cache\WidgetCacheManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HealthCheckService
{
    /**
     * Perform a non-destructive system health inspection.
     *
     * @return array{
     *     status: 'healthy'|'degraded'|'unhealthy',
     *     timestamp: string,
     *     environment: string,
     *     checks: array<string, mixed>,
     *     system: array<string, mixed>
     * }
     */
    public function check(): array
    {
        $dbCheck = $this->checkDatabase();
        $cacheCheck = $this->checkCache();
        $storageCheck = $this->checkStorage();
        $queueCheck = $this->checkQueue();

        $criticalHealthy = ($dbCheck['status'] === 'ok') && ($cacheCheck['status'] === 'ok');
        $allHealthy = $criticalHealthy && ($storageCheck['status'] === 'ok') && ($queueCheck['status'] === 'ok');

        $overallStatus = 'healthy';
        if (! $criticalHealthy) {
            $overallStatus = 'unhealthy';
        } elseif (! $allHealthy) {
            $overallStatus = 'degraded';
        }

        return [
            'status'      => $overallStatus,
            'timestamp'   => now()->toIso8601String(),
            'environment' => app()->environment(),
            'checks'      => [
                'database' => $dbCheck,
                'cache'    => $cacheCheck,
                'storage'  => $storageCheck,
                'queue'    => $queueCheck,
            ],
            'system'      => [
                'php_version'     => PHP_VERSION,
                'laravel_version' => app()->version(),
                'memory_usage_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'memory_peak_mb'  => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'server_timezone' => date_default_timezone_get(),
            ],
        ];
    }

    protected function checkDatabase(): array
    {
        $start = hrtime(true);
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
            $latencyMs = round((hrtime(true) - $start) / 1e6, 2);

            return [
                'status'     => 'ok',
                'latency_ms' => $latencyMs,
                'driver'     => DB::connection()->getDriverName(),
                'database'   => DB::connection()->getDatabaseName(),
            ];
        } catch (Throwable $e) {
            Log::error('[HealthCheck] Database check failed: ' . $e->getMessage());
            return [
                'status'  => 'failed',
                'error'   => $e->getMessage(),
                'driver'  => config('database.default'),
            ];
        }
    }

    protected function checkCache(): array
    {
        $start = hrtime(true);
        $testKey = 'health_ping_' . uniqid();
        try {
            Cache::put($testKey, 'ok', 5);
            $val = Cache::get($testKey);
            Cache::forget($testKey);
            $latencyMs = round((hrtime(true) - $start) / 1e6, 2);

            if ($val !== 'ok') {
                throw new \RuntimeException('Cache write/read roundtrip returned unexpected value.');
            }

            return [
                'status'            => 'ok',
                'latency_ms'        => $latencyMs,
                'driver'            => config('cache.default'),
                'widget_version_eng' => WidgetCacheManager::version('engagements'),
                'widget_version_cmp' => WidgetCacheManager::version('complaints'),
                'widget_version_act' => WidgetCacheManager::version('officer_actions'),
            ];
        } catch (Throwable $e) {
            Log::error('[HealthCheck] Cache check failed: ' . $e->getMessage());
            return [
                'status' => 'failed',
                'error'  => $e->getMessage(),
                'driver' => config('cache.default'),
            ];
        }
    }

    protected function checkStorage(): array
    {
        $start = hrtime(true);
        $testFile = 'health_check_' . uniqid() . '.txt';
        try {
            Storage::disk('public')->put($testFile, 'ok');
            $content = Storage::disk('public')->get($testFile);
            Storage::disk('public')->delete($testFile);
            $latencyMs = round((hrtime(true) - $start) / 1e6, 2);

            return [
                'status'     => 'ok',
                'latency_ms' => $latencyMs,
                'disk'       => 'public',
            ];
        } catch (Throwable $e) {
            Log::warning('[HealthCheck] Public storage check warning: ' . $e->getMessage());
            return [
                'status' => 'degraded',
                'error'  => $e->getMessage(),
                'disk'   => 'public',
            ];
        }
    }

    protected function checkQueue(): array
    {
        try {
            $pendingJobs = 0;
            $failedJobs = 0;

            try {
                $pendingJobs = DB::table('jobs')->count();
            } catch (Throwable) {
                // Table does not exist
            }

            try {
                $failedJobs = DB::table('failed_jobs')->count();
            } catch (Throwable) {
                // Table does not exist
            }

            return [
                'status'       => 'ok',
                'driver'       => config('queue.default'),
                'pending_jobs' => $pendingJobs,
                'failed_jobs'  => $failedJobs,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'degraded',
                'error'  => $e->getMessage(),
                'driver' => config('queue.default'),
            ];
        }
    }
}
