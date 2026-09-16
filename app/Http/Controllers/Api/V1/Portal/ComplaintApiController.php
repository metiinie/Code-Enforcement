<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Domain\Complaints\Actions\CreateComplaintAction;
use App\Domain\Complaints\Actions\TrackComplaintAction;
use App\Domain\Complaints\DTOs\ComplaintData;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplaintApiController extends Controller
{
    public function store(Request $request, CreateComplaintAction $action): JsonResponse
    {
        $dto = ComplaintData::fromRequest($request);
        $complaint = $action->execute($dto);

        return response()->json([
            'success' => true,
            'message' => 'Complaint registered successfully.',
            'data' => [
                'ticket_number' => $complaint->ticket_number,
                'status' => $complaint->status,
                'priority' => $complaint->priority,
                'created_at' => $complaint->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function show(string $ticket, TrackComplaintAction $tracker): JsonResponse
    {
        $result = $tracker->execute($ticket);

        if (! $result) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket number not found.',
            ], 404);
        }

        $complaint = $result['complaint'];
        $updates = $result['updates'];

        return response()->json([
            'success' => true,
            'data' => [
                'ticket_number' => $complaint->ticket_number,
                'description' => $complaint->description,
                'complaint_type' => $complaint->complaint_type,
                'status' => $complaint->status,
                'priority' => $complaint->priority,
                'assigned_to_name' => $complaint->assignedTo?->name,
                'incident_date' => $complaint->incident_date?->toDateString(),
                'incident_location' => $complaint->incident_location,
                'created_at' => $complaint->created_at?->toIso8601String(),
                'resolved_at' => $complaint->resolved_at?->toIso8601String(),
                'resolution' => $complaint->resolution,
                'public_updates' => $updates->map(fn($u) => [
                    'id' => $u->id,
                    'title' => $u->title,
                    'notes' => $u->notes,
                    'created_at' => $u->created_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    public function live(Request $request, string $ticket): JsonResponse
    {
        $complaint = \App\Models\Complaint::where('ticket_number', $ticket)->first();

        if (! $complaint) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket number not found.',
            ], 404);
        }

        $lastUpdated = $complaint->updated_at ?? $complaint->created_at;
        $clientSince = $request->query('since') ?? $request->header('If-Modified-Since');

        if ($clientSince && $lastUpdated && strtotime($clientSince) >= $lastUpdated->timestamp) {
            return response()->json([
                'success' => true,
                'not_modified' => true,
                'status' => $complaint->status,
                'updated_at' => $lastUpdated->toIso8601String(),
            ], 200);
        }

        return response()->json([
            'success' => true,
            'not_modified' => false,
            'data' => [
                'ticket_number'    => $complaint->ticket_number,
                'status'           => $complaint->status,
                'priority'         => $complaint->priority,
                'assigned_to_name' => $complaint->assignedTo?->name,
                'resolved_at'      => $complaint->resolved_at?->toIso8601String(),
                'updated_at'       => $lastUpdated?->toIso8601String(),
            ],
        ]);
    }
}
