<?php

namespace App\Http\Controllers\Api\V1\Field;

use App\Domain\Awareness\Actions\RecordEngagementAction;
use App\Domain\Awareness\Actions\RecordVolunteerTipAction;
use App\Domain\Awareness\DTOs\EngagementData;
use App\Http\Controllers\Controller;
use App\Models\AwarenessEngagement;
use App\Models\Campaign;
use App\Models\SubCity;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class FieldApiController extends Controller
{
    public function masterData(Request $request): JsonResponse
    {
        $user = $request->user();

        $campaignsQuery = Campaign::where('status', 'active')
            ->with('woreda:id,name_am');

        if ($user && $user->woreda_id) {
            $campaignsQuery->where('woreda_id', $user->woreda_id);
        }

        $campaigns = $campaignsQuery->get()->map(fn($c) => [
            'id'          => $c->id,
            'name_am'     => $c->name_am,
            'category'    => $c->category,
            'sub_city_id' => $c->sub_city_id,
            'woreda_id'   => $c->woreda_id,
        ]);

        $subCities = SubCity::orderBy('name_am')->get(['id', 'name_am']);
        $woredas = Woreda::orderBy('name_am')->get(['id', 'name_am', 'sub_city_id']);

        $violationTypes = collect(AwarenessEngagement::violationLabels())
            ->map(fn($label, $key) => ['key' => $key, 'label' => $label])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'cached_at'      => now()->toIso8601String(),
                'campaigns'      => $campaigns,
                'sub_cities'     => $subCities,
                'woredas'        => $woredas,
                'violation_types' => $violationTypes,
            ],
        ]);
    }

    public function sync(
        Request $request,
        RecordEngagementAction $recordEngagement,
        RecordVolunteerTipAction $recordTip
    ): JsonResponse {
        $user = $request->user();
        $results = [];

        if (!$request->has('records') || !is_array($request->records)) {
            return response()->json([
                'success' => false,
                'error' => 'No records array provided.',
            ], 400);
        }

        foreach ($request->records as $raw) {
            try {
                DB::beginTransaction();

                $type = $raw['record_type'] ?? 'awareness_engagement';

                if ($type === 'awareness_engagement') {
                    $validator = Validator::make($raw, [
                        'local_uuid'       => 'required|uuid',
                        'campaign_id'      => 'required|integer|exists:campaigns,id',
                        'engagement_type'  => 'required|string',
                        'sub_city_id'      => 'required|integer|exists:sub_cities,id',
                        'woreda_id'        => 'required|integer|exists:woredas,id',
                        'violation_type'   => 'required|string',
                        'session_datetime' => 'required|date',
                    ]);

                    if ($validator->fails()) {
                        DB::rollBack();
                        $results[] = [
                            'local_uuid' => $raw['local_uuid'] ?? 'unknown',
                            'status' => 'error',
                            'reason' => $validator->errors()->first(),
                        ];
                        continue;
                    }

                    if (AwarenessEngagement::where('local_uuid', $raw['local_uuid'])->exists()) {
                        DB::rollBack();
                        $results[] = [
                            'local_uuid' => $raw['local_uuid'],
                            'status' => 'skipped',
                            'reason' => 'Already synced',
                        ];
                        continue;
                    }

                    $dto = EngagementData::fromSyncPayload($raw, $user->id);
                    $engagement = $recordEngagement->execute($dto);

                    $results[] = [
                        'local_uuid' => $raw['local_uuid'],
                        'status' => 'synced',
                        'server_id' => $engagement->id,
                    ];

                } elseif ($type === 'volunteer_tip') {
                    $validator = Validator::make($raw, [
                        'local_uuid'         => 'required|uuid',
                        'violation_type'     => 'required|string',
                        'violation_location' => 'required|string',
                        'sub_city_id'        => 'required|integer|exists:sub_cities,id',
                        'woreda_id'          => 'required|integer|exists:woredas,id',
                        'violation_date'     => 'required|date',
                        'reported_date'      => 'required|date',
                    ]);

                    if ($validator->fails()) {
                        DB::rollBack();
                        $results[] = [
                            'local_uuid' => $raw['local_uuid'] ?? 'unknown',
                            'status' => 'error',
                            'reason' => $validator->errors()->first(),
                        ];
                        continue;
                    }

                    if (VolunteerTip::where('local_uuid', $raw['local_uuid'])->exists()) {
                        DB::rollBack();
                        $results[] = [
                            'local_uuid' => $raw['local_uuid'],
                            'status' => 'skipped',
                            'reason' => 'Already synced',
                        ];
                        continue;
                    }

                    $tip = $recordTip->execute($raw, $user->id);

                    $results[] = [
                        'local_uuid' => $raw['local_uuid'],
                        'status' => 'synced',
                        'server_id' => $tip->id,
                    ];
                }

                DB::commit();

            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Field sync failed: ' . $e->getMessage());
                $results[] = [
                    'local_uuid' => $raw['local_uuid'] ?? 'unknown',
                    'status' => 'error',
                    'reason' => 'Server Error: ' . $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success'   => true,
            'synced_at' => now()->toIso8601String(),
            'results'   => $results,
        ]);
    }

    public function myEngagements(Request $request): JsonResponse
    {
        $user = $request->user();

        $engagements = AwarenessEngagement::where('created_by', $user->id)
            ->with(['campaign:id,name_am', 'woreda:id,name_am'])
            ->latest('session_datetime')
            ->limit(25)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $engagements,
        ]);
    }
}
