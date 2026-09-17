<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ApiPerformanceTelemetry
{
    /**
     * Handle an incoming API request and inject observability telemetry headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $request->header('X-Request-Id') ?: (string) Str::uuid();

        // High-resolution start time
        $startTime = hrtime(true);

        // Track queries for this request
        DB::flushQueryLog();
        DB::enableQueryLog();

        /** @var Response $response */
        $response = $next($request);

        $durationMs = round((hrtime(true) - $startTime) / 1e6, 2);
        $queries = DB::getQueryLog();
        $queryCount = count($queries);
        $memoryPeakMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

        // Inject telemetry headers into response
        $response->headers->set('X-Request-Id', $requestId);
        $response->headers->set('X-Response-Time-Ms', (string) $durationMs);
        $response->headers->set('X-Query-Count', (string) $queryCount);
        $response->headers->set('X-Memory-Peak-Mb', (string) $memoryPeakMb);

        // Warn on slow endpoints (>500ms)
        if ($durationMs > 500) {
            Log::warning("[SlowApiRequest] {$request->method()} {$request->path()} took {$durationMs}ms ({$queryCount} queries)", [
                'request_id' => $requestId,
                'ip'         => $request->ip(),
                'duration'   => $durationMs,
                'queries'    => $queryCount,
            ]);
        }

        // Warn on potential N+1 or high query volume (>15 queries)
        if ($queryCount > 15) {
            Log::warning("[HighQueryCount] {$request->method()} {$request->path()} executed {$queryCount} queries", [
                'request_id' => $requestId,
                'query_count' => $queryCount,
            ]);
        }

        return $response;
    }
}
