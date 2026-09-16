<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Domain\Tips\Actions\SubmitPublicTipAction;
use App\Domain\Tips\Actions\TrackAnonymousTipAction;
use App\Domain\Tips\DTOs\PublicTipData;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TipApiController extends Controller
{
    public function store(Request $request, SubmitPublicTipAction $action): JsonResponse
    {
        $dto = PublicTipData::fromRequest($request);
        $result = $action->execute($dto);
        $tip = $result['tip'];

        return response()->json([
            'success' => true,
            'message' => 'Tip submitted successfully.',
            'data' => [
                'tip_number' => $tip->tip_number,
                'is_anonymous' => (bool) $tip->is_anonymous,
                'tracking_token' => $tip->access_token,
                'tracking_url' => $result['tracking_url'],
                'created_at' => $tip->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function show(string $token, TrackAnonymousTipAction $tracker): JsonResponse
    {
        $tip = $tracker->execute($token);

        if (! $tip) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired tip tracking token.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'tip_number' => $tip->tip_number,
                'tip_type' => $tip->tip_type,
                'location' => $tip->location,
                'status' => $tip->status,
                'created_at' => $tip->created_at?->toIso8601String(),
                'last_accessed' => $tip->last_accessed?->toIso8601String(),
            ],
        ]);
    }
}
