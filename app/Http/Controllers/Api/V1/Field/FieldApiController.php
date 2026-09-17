<?php

namespace App\Http\Controllers\Api\V1\Field;

use App\Domain\Awareness\Actions\RecordEngagementAction;
use App\Domain\Awareness\Actions\RecordVolunteerTipAction;
use App\Domain\Awareness\DTOs\EngagementData;
use App\Http\Controllers\Controller;
use App\Models\AwarenessEngagement;
use App\Models\Campaign;
use App\Models\FieldAttachment;
use App\Models\SubCity;
use App\Models\VolunteerTip;
use App\Models\Woreda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class FieldApiController extends Controller
{
    public function masterData(Request $request): JsonResponse
    {
        $user = $request->user();
        $since = $request->query('since') ?? $request->query('last_synced_at');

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
                'server_time'    => now()->toIso8601String(),
                'cached_at'      => now()->toIso8601String(),
                'is_delta'       => !empty($since),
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
                $clientUpdatedAt = isset($raw['client_updated_at']) ? Carbon::parse($raw['client_updated_at']) : null;
                $strategy = $raw['resolution_strategy'] ?? 'last_write_wins'; // 'last_write_wins', 'client_wins', 'server_wins'
                $isUpdateRequested = (bool) ($raw['is_update'] ?? false);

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

                    $existing = AwarenessEngagement::where('local_uuid', $raw['local_uuid'])->first();

                    if ($existing) {
                        // Conflict Detection & Resolution
                        if ($isUpdateRequested || $strategy === 'client_wins') {
                            $existing->update([
                                'campaign_id'       => $raw['campaign_id'],
                                'engagement_type'   => $raw['engagement_type'],
                                'sub_city_id'       => $raw['sub_city_id'],
                                'woreda_id'         => $raw['woreda_id'],
                                'violation_type'    => $raw['violation_type'],
                                'session_datetime'  => $raw['session_datetime'],
                                'headcount'         => $raw['headcount'] ?? $existing->headcount,
                                'citizen_name'      => $raw['citizen_name'] ?? $existing->citizen_name,
                                'final_description' => $raw['final_description'] ?? $existing->final_description,
                                'local_updated_at'  => $clientUpdatedAt ?? now(),
                                'server_version'    => $existing->server_version + 1,
                            ]);

                            DB::commit();
                            $results[] = [
                                'local_uuid'     => $raw['local_uuid'],
                                'status'         => 'updated',
                                'server_id'      => $existing->id,
                                'server_version' => $existing->server_version,
                            ];
                            continue;
                        }

                        // If already synced and no update requested
                        DB::rollBack();
                        $results[] = [
                            'local_uuid'     => $raw['local_uuid'],
                            'status'         => 'skipped',
                            'reason'         => 'Already synced',
                            'server_id'      => $existing->id,
                            'server_version' => $existing->server_version,
                        ];
                        continue;
                    }

                    $dto = EngagementData::fromSyncPayload($raw, $user->id);
                    $engagement = $recordEngagement->execute($dto);
                    $engagement->update([
                        'local_updated_at' => $clientUpdatedAt ?? now(),
                        'server_version'   => 1,
                    ]);

                    $results[] = [
                        'local_uuid'     => $raw['local_uuid'],
                        'status'         => 'synced',
                        'server_id'      => $engagement->id,
                        'server_version' => 1,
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

                    $existing = VolunteerTip::where('local_uuid', $raw['local_uuid'])->first();

                    if ($existing) {
                        if ($isUpdateRequested || $strategy === 'client_wins') {
                            $existing->update([
                                'violation_type'     => $raw['violation_type'],
                                'violation_location' => $raw['violation_location'],
                                'sub_city_id'        => $raw['sub_city_id'],
                                'woreda_id'          => $raw['woreda_id'],
                                'suspect_name'       => $raw['suspect_name'] ?? $existing->suspect_name,
                                'local_updated_at'   => $clientUpdatedAt ?? now(),
                                'server_version'     => $existing->server_version + 1,
                            ]);

                            DB::commit();
                            $results[] = [
                                'local_uuid'     => $raw['local_uuid'],
                                'status'         => 'updated',
                                'server_id'      => $existing->id,
                                'server_version' => $existing->server_version,
                            ];
                            continue;
                        }

                        DB::rollBack();
                        $results[] = [
                            'local_uuid'     => $raw['local_uuid'],
                            'status'         => 'skipped',
                            'reason'         => 'Already synced',
                            'server_id'      => $existing->id,
                            'server_version' => $existing->server_version,
                        ];
                        continue;
                    }

                    $tip = $recordTip->execute($raw, $user->id);
                    $tip->update([
                        'local_updated_at' => $clientUpdatedAt ?? now(),
                        'server_version'   => 1,
                    ]);

                    $results[] = [
                        'local_uuid'     => $raw['local_uuid'],
                        'status'         => 'synced',
                        'server_id'      => $tip->id,
                        'server_version' => 1,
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

    public function uploadAttachment(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'file'        => 'required|file|image|max:10240',
            'local_uuid'  => 'required|uuid',
            'entity_type' => 'required|string|in:awareness_engagement,volunteer_tip',
            'entity_uuid' => 'required|uuid',
            'caption'     => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error'   => $validator->errors()->first(),
            ], 422);
        }

        // Idempotency check: if local_uuid was already uploaded
        $existing = FieldAttachment::where('local_uuid', $request->local_uuid)->first();
        if ($existing) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id'         => $existing->id,
                    'local_uuid' => $existing->local_uuid,
                    'file_path'  => $existing->file_path,
                    'url'        => $existing->url,
                    'status'     => 'synced',
                ],
            ]);
        }

        $file = $request->file('file');
        $storedPath = $file->store('field_evidence', 'public');

        $attachment = FieldAttachment::create([
            'local_uuid'  => $request->local_uuid,
            'entity_type' => $request->entity_type,
            'entity_uuid' => $request->entity_uuid,
            'file_path'   => $storedPath,
            'file_name'   => $file->getClientOriginalName(),
            'mime_type'   => $file->getClientMimeType() ?? 'image/jpeg',
            'file_size'   => $file->getSize(),
            'uploaded_by' => $user->id,
            'caption'     => $request->caption,
        ]);

        // Link with parent entity if exists
        if ($request->entity_type === 'awareness_engagement') {
            $engagement = AwarenessEngagement::where('local_uuid', $request->entity_uuid)->first();
            if ($engagement) {
                $photos = is_array($engagement->violation_photo_path) ? $engagement->violation_photo_path : [];
                $photos[] = $storedPath;
                $engagement->update(['violation_photo_path' => $photos]);
            }
        } elseif ($request->entity_type === 'volunteer_tip') {
            $tip = VolunteerTip::where('local_uuid', $request->entity_uuid)->first();
            if ($tip && empty($tip->evidence_photo)) {
                $tip->update(['evidence_photo' => $storedPath]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id'         => $attachment->id,
                'local_uuid' => $attachment->local_uuid,
                'file_path'  => $attachment->file_path,
                'url'        => $attachment->url,
                'status'     => 'synced',
            ],
        ], 201);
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

    public function alerts(Request $request): JsonResponse
    {
        $user = $request->user();

        // 1. High-urgency volunteer tips in user's jurisdiction
        $tipsQuery = VolunteerTip::whereIn('urgency_level', ['high', 'immediate'])
            ->with(['subCity:id,name_am', 'woreda:id,name_am'])
            ->latest()
            ->limit(10);

        if ($user && $user->woreda_id) {
            $tipsQuery->where('woreda_id', $user->woreda_id);
        } elseif ($user && $user->sub_city_id) {
            $tipsQuery->where('sub_city_id', $user->sub_city_id);
        }

        $tips = $tipsQuery->get()->map(fn($t) => [
            'id'             => $t->id,
            'type'           => 'urgent_tip',
            'title'          => 'አስቸኳይ ጥቆማ: ' . ($t->violation_type ?? 'የደንብ ጥሰት'),
            'location'       => $t->violation_location,
            'urgency'        => $t->urgency_level,
            'date'           => $t->reported_date?->toDateString(),
            'sub_city_name'  => $t->subCity?->name_am,
            'woreda_name'    => $t->woreda?->name_am,
        ]);

        // 2. High-priority complaints in user's jurisdiction
        $complaintsQuery = \App\Models\Complaint::where('status', 'pending')
            ->whereIn('priority', ['high', 'urgent'])
            ->with(['subCity:id,name_am', 'woreda:id,name_am'])
            ->latest()
            ->limit(10);

        if ($user && $user->woreda_id) {
            $complaintsQuery->where('woreda_id', $user->woreda_id);
        } elseif ($user && $user->sub_city_id) {
            $complaintsQuery->where('sub_city_id', $user->sub_city_id);
        }

        $complaints = $complaintsQuery->get()->map(fn($c) => [
            'id'            => $c->id,
            'type'          => 'pending_complaint',
            'ticket_number' => $c->ticket_number,
            'title'         => 'አዲስ አቤቱታ: ' . ($c->subject ?? $c->complaint_type),
            'location'      => $c->incident_location,
            'priority'      => $c->priority,
            'date'          => $c->created_at?->toDateString(),
        ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'total_alerts' => $tips->count() + $complaints->count(),
                'tips'         => $tips,
                'complaints'   => $complaints,
                'checked_at'   => now()->toIso8601String(),
            ],
        ]);
    }
}
