<?php

namespace App\Filament\Widgets;

use App\Models\AwarenessEngagement;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class EngagementByTypeChart extends ChartWidget
{
    public function getHeading(): ?string
    {
        return __('Engagement Strategies Used');
    }
    protected static bool $isLazy = false;
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 1;

    public static function canView(): bool
    {
        return auth()->check() && auth()->user()->hasAnyRole([
            'super_admin', 'admin', 'woreda_coordinator',
            'supervisor', 'officer', 'field_officer', 'enforcement_officer'
        ]);
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $cacheKey = \App\Services\Cache\WidgetCacheManager::key(
            'widget_engagement_type',
            'engagements',
            $user?->id,
            $user?->getRoleNames()->toArray() ?? []
        );

        return cache()->remember($cacheKey, 60, function () use ($user) {
            $query = AwarenessEngagement::query()
                ->select('engagement_type', DB::raw('count(*) as total'))
                ->groupBy('engagement_type');

            if ($user?->hasRole('admin') && $user->sub_city_id) {
                $query->where('sub_city_id', $user->sub_city_id);
            } elseif ($user?->hasRole('woreda_coordinator') && $user->woreda_id) {
                $query->where('woreda_id', $user->woreda_id);
            }

            $data = $query->get();

            $labels = [];
            $counts = [];

            foreach ($data as $row) {
                $formattedLabel = ucfirst(str_replace('_', ' ', $row->engagement_type));
                $labels[] = __($formattedLabel);
                $counts[] = $row->total;
            }

            return [
                'datasets' => [
                    [
                        'label' => __('Total Engagements'),
                        'data' => $counts,
                        'backgroundColor' => ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                    ],
                ],
                'labels' => $labels,
            ];
        });
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
