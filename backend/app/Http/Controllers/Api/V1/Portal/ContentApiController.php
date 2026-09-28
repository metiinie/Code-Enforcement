<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ContentApiController extends Controller
{
    public function announcements(): JsonResponse
    {
        $page = request()->get('page', 1);
        $payload = Cache::remember("portal_announcements_p{$page}", 180, function () {
            $announcements = Announcement::query()
                ->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('publish_date')
                        ->orWhere('publish_date', '<=', now());
                })
                ->orderByDesc('is_urgent')
                ->orderByDesc('created_at')
                ->paginate(10);

            return [
                'data' => $announcements->items(),
                'meta' => [
                    'current_page' => $announcements->currentPage(),
                    'last_page' => $announcements->lastPage(),
                    'per_page' => $announcements->perPage(),
                    'total' => $announcements->total(),
                ],
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $payload['data'],
            'meta' => $payload['meta'],
        ]);
    }

    public function announcement(int $id): JsonResponse
    {
        $announcement = Cache::remember("portal_announcement_{$id}", 300, function () use ($id) {
            return Announcement::where('is_active', true)->find($id);
        });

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
        $faqs = Cache::remember('portal_faqs_list', 3600, function () {
            $raw = SiteSetting::get('faqs', '[]');
            return json_decode($raw, true) ?: [];
        });

        return response()->json([
            'success' => true,
            'data' => $faqs,
        ]);
    }
}
