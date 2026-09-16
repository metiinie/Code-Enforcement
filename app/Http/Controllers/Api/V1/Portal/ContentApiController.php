<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class ContentApiController extends Controller
{
    public function announcements(): JsonResponse
    {
        $announcements = Announcement::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('publish_date')
                    ->orWhere('publish_date', '<=', now());
            })
            ->orderByDesc('is_urgent')
            ->orderByDesc('created_at')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $announcements->items(),
            'meta' => [
                'current_page' => $announcements->currentPage(),
                'last_page' => $announcements->lastPage(),
                'per_page' => $announcements->perPage(),
                'total' => $announcements->total(),
            ],
        ]);
    }

    public function announcement(int $id): JsonResponse
    {
        $announcement = Announcement::where('is_active', true)->find($id);

        if (! $announcement) {
            return response()->json([
                'success' => false,
                'message' => 'Announcement not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $announcement,
        ]);
    }

    public function faqs(): JsonResponse
    {
        $raw = SiteSetting::get('faqs', '[]');
        $faqs = json_decode($raw, true) ?: [];

        return response()->json([
            'success' => true,
            'data' => $faqs,
        ]);
    }
}
