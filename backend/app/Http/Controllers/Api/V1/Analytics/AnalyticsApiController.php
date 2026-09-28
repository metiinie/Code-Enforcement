<?php

namespace App\Http\Controllers\Api\V1\Analytics;

use App\Http\Controllers\Controller;
use App\Models\AwarenessEngagement;
use App\Models\Complaint;
use App\Models\ConfiscatedAsset;
use App\Models\SubCity;
use App\Models\VolunteerTip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsApiController extends Controller
{
    /**
     * Sub-city municipal geographical coordinates dictionary (Addis Ababa).
     */
    private const SUBCITY_COORDINATES = [
        'Addis Ketema'      => ['lat' => 9.0328, 'lng' => 38.7360],
        'Akaki Kaliti'      => ['lat' => 8.8950, 'lng' => 38.7750],
        'Arada'             => ['lat' => 9.0345, 'lng' => 38.7525],
        'Bole'              => ['lat' => 8.9950, 'lng' => 38.7880],
        'Gullele'           => ['lat' => 9.0620, 'lng' => 38.7320],
        'Kirkos'            => ['lat' => 9.0120, 'lng' => 38.7610],
        'Kolfe Keranio'     => ['lat' => 9.0200, 'lng' => 38.7050],
        'Lemi Kura'         => ['lat' => 9.0150, 'lng' => 38.8350],
        'Lideta'            => ['lat' => 9.0100, 'lng' => 38.7350],
        'Nifas Silk-Lafto'  => ['lat' => 8.9600, 'lng' => 38.7400],
        'Yeka'              => ['lat' => 9.0350, 'lng' => 38.8050],
    ];

    /**
     * GET /api/v1/analytics/heatmap
     * Returns geographic clusters and intensity weights for Addis Ababa sub-cities.
     */
    public function heatmap(Request $request): JsonResponse
    {
        $payload = Cache::remember('analytics_heatmap_payload', 180, function () {
            $subCities = SubCity::all();

            // 1. Complaint counts by sub-city (via woreda relation)
            $complaintsBySubCity = Complaint::whereNotNull('incident_location')
                ->select('incident_location', DB::raw('count(*) as total'))
                ->groupBy('incident_location')
                ->pluck('total', 'incident_location');

            // 2. Awareness engagements by sub-city
            $engagementsBySubCity = AwarenessEngagement::where('status', 'approved')
                ->select('sub_city_id', DB::raw('count(*) as total'), DB::raw('sum(headcount) as citizens_reached'))
                ->groupBy('sub_city_id')
                ->get()
                ->keyBy('sub_city_id');

            // 3. Tips by sub-city
            $tipsBySubCity = VolunteerTip::select('sub_city_id', DB::raw('count(*) as total'))
                ->groupBy('sub_city_id')
                ->pluck('total', 'sub_city_id');

            // 4. Confiscations value by sub-city
            $confiscationsBySubCity = ConfiscatedAsset::select('transferred_to_sub_city_id', DB::raw('sum(estimated_value) as total_val'))
                ->whereNotNull('transferred_to_sub_city_id')
                ->groupBy('transferred_to_sub_city_id')
                ->pluck('total_val', 'transferred_to_sub_city_id');

            $clusters = $subCities->map(function ($subCity) use (
                $complaintsBySubCity,
                $engagementsBySubCity,
                $tipsBySubCity,
                $confiscationsBySubCity
            ) {
                $coords = self::SUBCITY_COORDINATES[$subCity->name_en] ?? ['lat' => 9.0100, 'lng' => 38.7500];
                $engagementData = $engagementsBySubCity->get($subCity->id);
                $engagementCount = $engagementData ? (int) $engagementData->total : 0;
                $citizensReached = $engagementData ? (int) $engagementData->citizens_reached : 0;
                $tipsCount = (int) ($tipsBySubCity->get($subCity->id) ?? 0);
                $confiscatedValue = (float) ($confiscationsBySubCity->get($subCity->id) ?? 0);

                // Compute composite intensity score (0.0 - 1.0)
                $intensity = min(1.0, round(($engagementCount * 0.3 + $tipsCount * 0.4 + ($confiscatedValue > 0 ? 0.3 : 0.1)) / 10, 2));

                return [
                    'sub_city_id'         => $subCity->id,
                    'name_am'             => $subCity->name_am,
                    'name_en'             => $subCity->name_en,
                    'latitude'            => $coords['lat'],
                    'longitude'           => $coords['lng'],
                    'intensity'           => max(0.1, $intensity),
                    'awareness_sessions'  => $engagementCount,
                    'citizens_reached'    => $citizensReached,
                    'volunteer_tips'      => $tipsCount,
                    'confiscated_value'   => $confiscatedValue,
                ];
            });

            return [
                'city'         => 'Addis Ababa',
                'center'       => ['lat' => 9.0200, 'lng' => 38.7500],
                'clusters'     => $clusters,
                'generated_at' => now()->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $payload,
        ]);
    }

    /**
     * GET /api/v1/analytics/correlation
     * Computes correlation indicators between awareness sessions and violation enforcement.
     */
    public function correlation(Request $request): JsonResponse
    {
        $payload = Cache::remember('analytics_correlation_payload', 180, function () {
            $subCities = SubCity::all();

            $metrics = $subCities->map(function ($sc) {
                $awarenessCount = AwarenessEngagement::where('sub_city_id', $sc->id)->where('status', 'approved')->count();
                $citizensEducated = (int) AwarenessEngagement::where('sub_city_id', $sc->id)->where('status', 'approved')->sum('headcount');
                $tipsLogged = VolunteerTip::where('sub_city_id', $sc->id)->count();
                $resolvedTips = VolunteerTip::where('sub_city_id', $sc->id)->where('status', 'action_taken')->count();

                // Compliance ratio: ratio of resolved enforcement actions to verified tips
                $complianceRate = $tipsLogged > 0 ? round(($resolvedTips / $tipsLogged) * 100, 1) : null;

                // Education effectiveness index (higher awareness with high resolution = proactive deterrence)
                $deterrenceScore = ($citizensEducated > 0 && $tipsLogged > 0)
                    ? round(min(100.0, ($citizensEducated / ($tipsLogged * 5)) * 10), 1)
                    : null;

                return [
                    'sub_city_id'            => $sc->id,
                    'name_am'                => $sc->name_am,
                    'name_en'                => $sc->name_en,
                    'awareness_sessions'     => $awarenessCount,
                    'citizens_educated'      => $citizensEducated,
                    'tips_received'          => $tipsLogged,
                    'actions_enforced'       => $resolvedTips,
                    'compliance_rate_pct'    => $complianceRate,
                    'deterrence_score'       => $deterrenceScore,
                    'data_status'            => $tipsLogged > 0 ? 'sufficient' : 'insufficient_data',
                ];
            });

            $totalSessions = $metrics->sum('awareness_sessions');
            $totalEducated = $metrics->sum('citizens_educated');
            $totalActions = $metrics->sum('actions_enforced');
            $totalTips = (int) $metrics->sum('tips_received');

            $overallCompliance = $totalTips > 0
                ? round(($totalActions / $totalTips) * 100, 1)
                : null;

            return [
                'summary' => [
                    'total_awareness_sessions'  => $totalSessions,
                    'total_citizens_educated'   => $totalEducated,
                    'total_enforcement_actions' => $totalActions,
                    'overall_compliance_rate'   => $overallCompliance,
                    'data_status'               => $totalTips > 0 ? 'sufficient' : 'insufficient_data',
                ],
                'sub_cities' => $metrics,
                'analyzed_at' => now()->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $payload,
        ]);
    }

    /**
     * GET /api/v1/analytics/summary
     * High-level executive KPIs for city leadership and public transparency.
     */
    public function summary(Request $request): JsonResponse
    {
        $payload = Cache::remember('analytics_summary_payload', 180, function () {
            $totalComplaints = Complaint::count();
            $resolvedComplaints = Complaint::where('status', 'resolved')->count();
            $totalEngagements = AwarenessEngagement::where('status', 'approved')->count();
            $citizensReached = (int) AwarenessEngagement::where('status', 'approved')->sum('headcount');
            $totalTips = VolunteerTip::count();
            $seizedAssetsCount = ConfiscatedAsset::count();
            $seizedAssetsValue = (float) ConfiscatedAsset::sum('estimated_value');

            $resolutionRate = $totalComplaints > 0
                ? round(($resolvedComplaints / $totalComplaints) * 100, 1)
                : 0.0;

            return [
                'total_complaints'           => $totalComplaints,
                'resolved_complaints'        => $resolvedComplaints,
                'resolution_rate_pct'        => $resolutionRate,
                'community_awareness_events' => $totalEngagements,
                'citizens_reached'           => $citizensReached,
                'verified_volunteer_tips'    => $totalTips,
                'confiscated_assets_count'   => $seizedAssetsCount,
                'confiscated_assets_value'   => $seizedAssetsValue,
                'currency'                   => 'ETB',
                'updated_at'                 => now()->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $payload,
        ]);
    }
}
