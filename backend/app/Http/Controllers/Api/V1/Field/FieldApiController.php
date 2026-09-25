<?php

namespace App\Http\Controllers\Api\V1\Field;

use App\Domain\Awareness\Actions\RecordEngagementAction;
use App\Domain\Awareness\Actions\RecordVolunteerTipAction;
use App\Domain\Awareness\DTOs\EngagementData;
use App\Http\Controllers\Controller;
use App\Domain\Complaints\Events\ComplaintStatusUpdated;
use App\Models\AwarenessEngagement;
use App\Models\Campaign;
use App\Models\Complaint;
use App\Models\ConfiscatedAsset;
use App\Models\FieldAttachment;
use App\Models\PenaltySchedule;
use App\Models\SubCity;
use App\Models\ViolationRecord;
use App\Models\ViolationType;
use App\Models\Violator;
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
                } elseif ($type === 'confiscation') {
                    $validator = Validator::make($raw, [
                        'local_uuid'             => 'required|uuid',
                        'description'            => 'required|string|min:3',
                        'quantity'               => 'required|integer|min:1',
                        'unit'                   => 'required|string',
                        'is_perishable'          => 'required|boolean',
                        'seizure_receipt_number' => 'required|string',
                        'estimated_value'        => 'required|numeric|min:0',
                        'violation_record_id'    => 'nullable|integer|exists:violation_records,id',
                        'complaint_id'           => 'nullable|integer|exists:complaints,id',
                    ]);

                    if ($validator->fails()) {
                        DB::rollBack();
                        $results[] = [
                            'local_uuid' => $raw['local_uuid'] ?? 'unknown',
                            'status'     => 'error',
                            'reason'     => $validator->errors()->first(),
                        ];
                        continue;
                    }

                    if (empty($raw['violation_record_id']) && empty($raw['complaint_id'])) {
                        DB::rollBack();
                        $results[] = [
                            'local_uuid' => $raw['local_uuid'] ?? 'unknown',
                            'status'     => 'error',
                            'reason'     => 'A seizure receipt cannot be generated without an active, verified Violation Record or Case/Complaint ID.',
                        ];
                        continue;
                    }

                    // Idempotency check: if local_uuid or receipt number was already recorded
                    $existing = ConfiscatedAsset::where('local_uuid', $raw['local_uuid'])
                        ->orWhere('seizure_receipt_number', $raw['seizure_receipt_number'])
                        ->first();

                    if ($existing) {
                        DB::commit();
                        $results[] = [
                            'local_uuid'     => $raw['local_uuid'],
                            'status'         => 'synced',
                            'server_id'      => $existing->id,
                            'server_version' => 1,
                        ];
                        continue;
                    }

                    $violationRecordId = $raw['violation_record_id'] ?? null;
                    if ($violationRecordId) {
                        $violationRecord = ViolationRecord::find($violationRecordId);
                        if ($user->sub_city_id && $violationRecord && $violationRecord->sub_city_id && $user->sub_city_id !== $violationRecord->sub_city_id) {
                            DB::rollBack();
                            $results[] = [
                                'local_uuid' => $raw['local_uuid'],
                                'status'     => 'error',
                                'reason'     => 'Unauthorized: You cannot attach a seizure to a violation outside your assigned sub-city jurisdiction.',
                            ];
                            continue;
                        }
                    } elseif (!empty($raw['complaint_id'])) {
                        $complaint = Complaint::find($raw['complaint_id']);
                        if ($complaint) {
                            $existingVr = ViolationRecord::where('reported_by', $user->id)
                                ->where('investigation_notes', 'like', "%{$complaint->ticket_number}%")
                                ->latest()
                                ->first();

                            if ($existingVr) {
                                $violationRecordId = $existingVr->id;
                            } else {
                                $violationType = ViolationType::first();
                                if (! $violationType) {
                                    $schedule = PenaltySchedule::firstOrCreate(
                                        ['name_en' => 'Standard Enforcement'],
                                        ['name_am' => 'መደበኛ ደንብ አስከባሪ', 'level' => 1, 'is_active' => true]
                                    );
                                    $violationType = ViolationType::firstOrCreate(
                                        ['code' => 'VT-GENERAL'],
                                        [
                                            'penalty_schedule_id' => $schedule->id,
                                            'name_am'             => 'አጠቃላይ የደንብ መተላለፍ',
                                            'name_en'             => 'General Code Violation',
                                            'fine_amount'         => 1000,
                                            'is_active'           => true,
                                        ]
                                    );
                                }
                                $violator = Violator::firstOrCreate(
                                    ['phone' => '0900000000', 'full_name_am' => "ተከሳሽ (የአቤቱታ ቁጥር {$complaint->ticket_number})"],
                                    [
                                        'type'         => 'individual',
                                        'full_name_en' => "Offender (Case {$complaint->ticket_number})",
                                        'sub_city_id'  => $complaint->sub_city_id ?? $user->sub_city_id ?? 1,
                                        'woreda_id'    => $complaint->woreda_id ?? $user->woreda_id ?? 1,
                                    ]
                                );

                                $vr = ViolationRecord::create([
                                    'violator_id'         => $violator->id,
                                    'violation_type_id'   => $violationType->id,
                                    'sub_city_id'         => $complaint->sub_city_id ?? $user->sub_city_id ?? 1,
                                    'woreda_id'           => $complaint->woreda_id ?? $user->woreda_id ?? 1,
                                    'specific_location'   => $complaint->incident_location ?? 'On-site',
                                    'violation_date'      => now()->toDateString(),
                                    'reported_by'         => $user->id,
                                    'status'              => 'open',
                                    'action_taken'        => 'confiscation',
                                    'investigation_notes' => "Confiscation enforcement on case {$complaint->ticket_number}: " . ($raw['notes'] ?? $raw['description']),
                                ]);

                                $violationRecordId = $vr->id;
                            }
                        }
                    }

                    $asset = ConfiscatedAsset::create([
                        'local_uuid'                 => $raw['local_uuid'],
                        'violation_record_id'        => $violationRecordId,
                        'description'                => $raw['description'],
                        'quantity'                   => $raw['quantity'],
                        'unit'                       => $raw['unit'],
                        'is_perishable'              => (bool) ($raw['is_perishable'] ?? false),
                        'seizure_receipt_number'     => $raw['seizure_receipt_number'],
                        'estimated_value'            => $raw['estimated_value'],
                        'seized_date'                => now()->toDateString(),
                        'seized_by'                  => $user->id,
                        'transferred_to_sub_city_id' => $user->sub_city_id ?? 1,
                        'status'                     => 'seized',
                        'notes'                      => $raw['notes'] ?? null,
                    ]);

                    if (!empty($raw['complaint_id'])) {
                        $complaint = Complaint::find($raw['complaint_id']);
                        if ($complaint) {
                            $existingItems = $complaint->confiscated_items ? "{$complaint->confiscated_items}, " : '';
                            $complaint->update([
                                'confiscated_items'     => "{$existingItems}{$raw['description']} ({$raw['quantity']} {$raw['unit']})",
                                'confiscated_value'     => ($complaint->confiscated_value ?? 0) + $raw['estimated_value'],
                                'confiscation_reason'   => $raw['notes'] ?? 'On-site illegal code violation enforcement',
                                'confiscation_location' => $complaint->incident_location ?? 'On-site',
                            ]);
                        }
                    }

                    $results[] = [
                        'local_uuid'     => $raw['local_uuid'],
                        'status'         => 'synced',
                        'server_id'      => $asset->id,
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
            'entity_type' => 'required|string|in:awareness_engagement,volunteer_tip,confiscated_asset,violation_record,complaint',
            'entity_uuid' => 'required|string',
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
        } elseif ($request->entity_type === 'complaint') {
            $complaint = Complaint::where('ticket_number', $request->entity_uuid)
                ->orWhere('id', is_numeric($request->entity_uuid) ? (int) $request->entity_uuid : 0)
                ->first();
            if ($complaint) {
                $attachments = is_array($complaint->attachments) ? $complaint->attachments : [];
                $attachments[] = $storedPath;
                $complaint->update(['attachments' => $attachments]);
            }
        } elseif ($request->entity_type === 'confiscated_asset') {
            $asset = ConfiscatedAsset::where('seizure_receipt_number', $request->entity_uuid)
                ->orWhere('id', is_numeric($request->entity_uuid) ? (int) $request->entity_uuid : 0)
                ->first();
            if ($asset && empty($asset->notes)) {
                $asset->update(['notes' => "Evidence photo: {$storedPath}"]);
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

        // 2. High-priority public enforcement complaints assigned to user or unassigned pending
        // (Internal affairs & officer grievances are strictly isolated from field alerts)
        $complaintsQuery = \App\Models\Complaint::publicEnforcement()
            ->whereIn('status', ['pending', 'assigned'])
            ->whereIn('priority', ['high', 'urgent'])
            ->latest()
            ->limit(10);

        if ($user && $user->id) {
            $complaintsQuery->where(function ($q) use ($user) {
                $q->whereNull('assigned_to')
                  ->orWhere('assigned_to', $user->id);
            });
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

    /**
     * GET /api/v1/field/complaints
     * Returns active assigned complaints for the authenticated field officer.
     */
    public function assignedComplaints(Request $request): JsonResponse
    {
        $user = $request->user();

        $complaints = Complaint::publicEnforcement()
            ->where('assigned_to', $user->id)
            ->whereIn('status', ['assigned', 'in_progress', 'pending'])
            ->latest('assigned_at')
            ->get()
            ->map(fn($c) => [
                'id'                  => $c->id,
                'ticket_number'       => $c->ticket_number,
                'complaint_type'      => $c->complaint_type,
                'description'         => $c->description,
                'incident_location'   => $c->incident_location,
                'incident_date'       => $c->incident_date?->toDateString(),
                'priority'            => $c->priority ?? 'medium',
                'status'              => $c->status,
                'complainant_name'    => $c->is_anonymous ? 'ስም-አልባ (Anonymous)' : $c->full_name,
                'complainant_phone'   => $c->is_anonymous ? null : $c->phone,
                'assigned_at'         => $c->assigned_at?->toIso8601String(),
                'attachments'         => $c->attachments ?? [],
                'confiscated_items'   => $c->confiscated_items,
                'confiscated_value'   => (float) ($c->confiscated_value ?? 0),
            ]);

        return response()->json([
            'success' => true,
            'data'    => $complaints,
        ]);
    }

    /**
     * POST /api/v1/field/complaints/{id}/action
     * Records on-site investigation and enforcement action by the field officer.
     */
    public function recordComplaintAction(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $complaint = Complaint::findOrFail($id);

        if ($complaint->assigned_to !== $user->id && ! $user->hasAnyRole(['super_admin', 'admin', 'woreda_coordinator', 'supervisor'])) {
            return response()->json([
                'success' => false,
                'error'   => 'Unauthorized to record action on this case.',
            ], 403);
        }

        // Segregation of Duties: Internal Affairs complaints cannot be actioned by field officers
        if ($complaint->isInternalAffairs() && ! $user->hasAnyRole(['super_admin', 'admin', 'call_center_manager', 'supervisor'])) {
            return response()->json([
                'success' => false,
                'error'   => 'Internal affairs and officer misconduct complaints cannot be resolved by field officers. These cases must be investigated by Internal Affairs / Administrative Oversight.',
            ], 403);
        }

        // Idempotency: If already resolved by this user with the same outcome
        if ($complaint->status === 'resolved' && $complaint->resolved_by === $user->id) {
            return response()->json([
                'success'    => true,
                'idempotent' => true,
                'message'    => 'Action already recorded on this case (idempotent replay).',
                'data'       => [
                    'id'            => $complaint->id,
                    'ticket_number' => $complaint->ticket_number,
                    'status'        => $complaint->status,
                    'resolved_at'   => $complaint->resolved_at?->toIso8601String(),
                ],
            ], 200);
        }

        $validator = Validator::make($request->all(), [
            'action_type'         => 'required|string|in:warning,fine,confiscation,no_violation,investigating',
            'investigation_notes' => 'required|string|min:5',
            'fine_amount'         => 'nullable|numeric|min:0',
            'resolution_status'   => 'nullable|string|in:in_progress,resolved',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error'   => $validator->errors()->first(),
            ], 422);
        }

        $newStatus = $request->resolution_status ?? ($request->action_type === 'investigating' ? 'in_progress' : 'resolved');
        $oldStatus = $complaint->status;

        $complaint->update([
            'status'              => $newStatus,
            'investigation_notes' => $request->investigation_notes,
            'resolution'          => "Action taken: {$request->action_type}. Notes: {$request->investigation_notes}",
            'resolved_by'         => $newStatus === 'resolved' ? $user->id : null,
            'resolved_at'         => $newStatus === 'resolved' ? now() : null,
        ]);

        if ($oldStatus !== $newStatus) {
            event(new ComplaintStatusUpdated($complaint, $oldStatus, $newStatus));
        }

        return response()->json([
            'success' => true,
            'message' => 'Action successfully recorded.',
            'data'    => [
                'id'            => $complaint->id,
                'ticket_number' => $complaint->ticket_number,
                'status'        => $complaint->status,
                'resolved_at'   => $complaint->resolved_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/v1/field/confiscations
     * Registers an on-site confiscated asset during enforcement.
     */
    public function recordConfiscation(Request $request): JsonResponse
    {
        $user = $request->user();

        // 1. Idempotency pre-flight: Return existing record on retry rather than crashing with 422
        $existingAsset = null;
        if ($request->filled('local_uuid')) {
            $existingAsset = ConfiscatedAsset::where('local_uuid', $request->local_uuid)->first();
        }
        if (! $existingAsset && $request->filled('seizure_receipt_number')) {
            $existingAsset = ConfiscatedAsset::where('seizure_receipt_number', $request->seizure_receipt_number)->first();
        }

        if ($existingAsset) {
            if ($existingAsset->seized_by === $user->id || $existingAsset->local_uuid === $request->local_uuid) {
                return response()->json([
                    'success'    => true,
                    'idempotent' => true,
                    'message'    => 'Confiscated asset already registered (idempotent replay).',
                    'data'       => [
                        'id'                     => $existingAsset->id,
                        'local_uuid'             => $existingAsset->local_uuid,
                        'seizure_receipt_number' => $existingAsset->seizure_receipt_number,
                        'description'            => $existingAsset->description,
                        'quantity'               => $existingAsset->quantity,
                        'estimated_value'        => (float) $existingAsset->estimated_value,
                        'status'                 => $existingAsset->status,
                        'created_at'             => $existingAsset->created_at?->toIso8601String(),
                    ],
                ], 200);
            }

            return response()->json([
                'success' => false,
                'error'   => 'The seizure receipt number has already been taken by another officer.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'local_uuid'             => 'nullable|uuid|unique:confiscated_assets,local_uuid',
            'client_operation_id'    => 'nullable|string',
            'violation_record_id'    => 'nullable|integer|exists:violation_records,id',
            'complaint_id'           => 'nullable|integer|exists:complaints,id',
            'description'            => 'required|string|min:3',
            'quantity'               => 'required|integer|min:1',
            'unit'                   => 'required|string',
            'is_perishable'          => 'required|boolean',
            'seizure_receipt_number' => 'required|string|unique:confiscated_assets,seizure_receipt_number',
            'estimated_value'        => 'required|numeric|min:0',
            'notes'                  => 'nullable|string',
        ]);

        if (! $request->filled('violation_record_id') && ! $request->filled('complaint_id')) {
            return response()->json([
                'success' => false,
                'error'   => 'A seizure receipt cannot be generated without an active, verified Violation Record or Case/Complaint ID.',
            ], 422);
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error'   => $validator->errors()->first(),
            ], 422);
        }

        $violationRecordId = $request->violation_record_id;

        if ($violationRecordId) {
            $violationRecord = ViolationRecord::findOrFail($violationRecordId);
            if ($user->sub_city_id && $violationRecord->sub_city_id && $user->sub_city_id !== $violationRecord->sub_city_id) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Unauthorized: You cannot attach a seizure to a violation outside your assigned sub-city jurisdiction.',
                ], 403);
            }
        } elseif ($request->complaint_id) {
            $complaint = Complaint::findOrFail($request->complaint_id);

            // Locate existing violation record for this specific case, or create one dedicated to it
            $existingVr = ViolationRecord::where('reported_by', $user->id)
                ->where('investigation_notes', 'like', "%{$complaint->ticket_number}%")
                ->latest()
                ->first();

            if ($existingVr) {
                $violationRecordId = $existingVr->id;
            } else {
                $violationType = ViolationType::first();
                if (! $violationType) {
                    $schedule = PenaltySchedule::firstOrCreate(
                        ['name_en' => 'Standard Enforcement'],
                        ['name_am' => 'መደበኛ ደንብ አስከባሪ', 'level' => 1, 'is_active' => true]
                    );
                    $violationType = ViolationType::firstOrCreate(
                        ['code' => 'VT-GENERAL'],
                        [
                            'penalty_schedule_id' => $schedule->id,
                            'name_am'             => 'አጠቃላይ የደንብ መተላለፍ',
                            'name_en'             => 'General Code Violation',
                            'fine_amount'         => 1000,
                            'is_active'           => true,
                        ]
                    );
                }
                $violator = Violator::firstOrCreate(
                    ['phone' => '0900000000', 'full_name_am' => "ተከሳሽ (የአቤቱታ ቁጥር {$complaint->ticket_number})"],
                    [
                        'type'          => 'individual',
                        'full_name_en'  => "Offender (Case {$complaint->ticket_number})",
                        'sub_city_id'   => $complaint->sub_city_id ?? $user->sub_city_id ?? 1,
                        'woreda_id'     => $complaint->woreda_id ?? $user->woreda_id ?? 1,
                    ]
                );

                $vr = ViolationRecord::create([
                    'violator_id'         => $violator->id,
                    'violation_type_id'   => $violationType->id,
                    'sub_city_id'         => $complaint->sub_city_id ?? $user->sub_city_id ?? 1,
                    'woreda_id'           => $complaint->woreda_id ?? $user->woreda_id ?? 1,
                    'specific_location'   => $complaint->incident_location ?? 'On-site',
                    'violation_date'      => now()->toDateString(),
                    'reported_by'         => $user->id,
                    'status'              => 'open',
                    'action_taken'        => 'confiscation',
                    'investigation_notes' => "Confiscation enforcement on case {$complaint->ticket_number}: " . ($request->notes ?? $request->description),
                ]);

                $violationRecordId = $vr->id;
            }
        }

        $asset = ConfiscatedAsset::create([
            'local_uuid'                 => $request->local_uuid,
            'violation_record_id'        => $violationRecordId,
            'description'                => $request->description,
            'quantity'                   => $request->quantity,
            'unit'                       => $request->unit,
            'is_perishable'              => (bool) $request->is_perishable,
            'seizure_receipt_number'     => $request->seizure_receipt_number,
            'estimated_value'            => $request->estimated_value,
            'seized_date'                => now()->toDateString(),
            'seized_by'                  => $user->id,
            'transferred_to_sub_city_id' => $user->sub_city_id ?? 1,
            'status'                     => 'seized',
            'notes'                      => $request->notes,
        ]);

        if ($request->complaint_id) {
            $complaint = Complaint::find($request->complaint_id);
            if ($complaint) {
                $existingItems = $complaint->confiscated_items ? "{$complaint->confiscated_items}, " : '';
                $complaint->update([
                    'confiscated_items'     => "{$existingItems}{$request->description} ({$request->quantity} {$request->unit})",
                    'confiscated_value'     => ($complaint->confiscated_value ?? 0) + $request->estimated_value,
                    'confiscation_reason'   => $request->notes ?? 'On-site illegal code violation enforcement',
                    'confiscation_location' => $complaint->incident_location ?? 'On-site',
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Confiscated asset successfully registered.',
            'data'    => [
                'id'                     => $asset->id,
                'seizure_receipt_number' => $asset->seizure_receipt_number,
                'description'            => $asset->description,
                'quantity'               => $asset->quantity,
                'estimated_value'        => (float) $asset->estimated_value,
                'status'                 => $asset->status,
                'created_at'             => $asset->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
