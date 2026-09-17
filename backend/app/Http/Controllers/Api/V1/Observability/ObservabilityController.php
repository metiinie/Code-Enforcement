<?php

namespace App\Http\Controllers\Api\V1\Observability;

use App\Http\Controllers\Controller;
use App\Services\Observability\HealthCheckService;
use App\Services\Observability\MetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ObservabilityController extends Controller
{
    /**
     * Inspect system health, dependencies (DB, Cache, Storage, Queue), and operational state.
     */
    public function health(HealthCheckService $service): JsonResponse
    {
        $report = $service->check();
        $statusCode = ($report['status'] === 'unhealthy') ? 503 : 200;

        return response()->json($report, $statusCode);
    }

    /**
     * Gather system and domain operational metrics.
     */
    public function metrics(MetricsService $service): JsonResponse
    {
        $metrics = $service->gather();

        return response()->json([
            'success' => true,
            'data'    => $metrics,
        ]);
    }
}
