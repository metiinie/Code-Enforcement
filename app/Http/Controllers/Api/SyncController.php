<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AwarenessEngagement;
use App\Models\EngagementAttendee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * SyncController — receives batched offline records from the paramilitary officer's device.
 *
 * POST /api/offline/sync
 * Body: { records: [ { local_uuid, engagement_type, ..., attendees: [] } ] }
 */
class SyncController extends Controller
{
    public function sync(Request $request)
    {
        $user = $request->user();
        $results = [];

        if (!$request->has('records') || !is_array($request->records)) {
            return response()->json(['error' => 'No records provided.'], 400);
        }

        foreach ($request->records as $raw) {
            try {
                DB::beginTransaction();

                $type = $raw['record_type'] ?? 'awareness_engagement';

                if ($type === 'awareness_engagement') {
                    // ── Awareness Engagement Sync ──
                    $validator = \Illuminate\Support\Facades\Validator::make($raw, [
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
                        $results[] = [ 'local_uuid' => $raw['local_uuid'] ?? 'unknown', 'status' => 'error', 'reason' => $validator->errors()->first() ];
                        continue;
                    }

                    if (AwarenessEngagement::where('local_uuid', $raw['local_uuid'])->exists()) {
                        DB::rollBack();
                        $results[] = [ 'local_uuid' => $raw['local_uuid'], 'status' => 'skipped', 'reason' => 'Already synced' ];
                        continue;
                    }

                    $engagementData = \App\Domain\Awareness\DTOs\EngagementData::fromSyncPayload($raw, $user->id);
                    $engagement = app(\App\Domain\Awareness\Actions\RecordEngagementAction::class)->execute($engagementData);

                    $results[] = [ 'local_uuid' => $raw['local_uuid'], 'status' => 'synced', 'server_id' => $engagement->id ];

                } else if ($type === 'volunteer_tip') {
                    // ── Volunteer Tip Sync ──
                    $validator = \Illuminate\Support\Facades\Validator::make($raw, [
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
                        $results[] = [ 'local_uuid' => $raw['local_uuid'] ?? 'unknown', 'status' => 'error', 'reason' => $validator->errors()->first() ];
                        continue;
                    }

                    $tip = app(\App\Domain\Awareness\Actions\RecordVolunteerTipAction::class)->execute($raw, $user->id);

                    $results[] = [ 'local_uuid' => $raw['local_uuid'], 'status' => 'synced', 'server_id' => $tip->id ];
                }

                DB::commit();

            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Offline sync failed: ' . $e->getMessage());
                $results[] = [ 'local_uuid' => $raw['local_uuid'] ?? 'unknown', 'status' => 'error', 'reason' => 'Server Error' ];
            }
        }

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'results'   => $results,
        ]);
    }
}
