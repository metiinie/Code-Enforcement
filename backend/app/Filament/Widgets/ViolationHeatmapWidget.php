<?php

namespace App\Filament\Widgets;

use App\Models\AwarenessEngagement;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ViolationHeatmapWidget extends ChartWidget
{
    public function getHeading(): ?string
    {
        return __('Violations Addressed');
    }
    protected static bool $isLazy = false;
    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 1;

    public static function canView(): bool
    {
        return auth()->check() && auth()->user()->hasAnyRole(['super_admin', 'admin', 'supervisor', 'woreda_coordinator', 'officer', 'field_officer', 'enforcement_officer']);
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $cacheKey = \App\Services\Cache\WidgetCacheManager::key(
            'widget_violation_heatmap',
            'engagements',
            $user?->id,
            $user?->getRoleNames()->toArray() ?? []
        );

        return cache()->remember($cacheKey, 60, function () use ($user) {
            $query = AwarenessEngagement::query()
                ->select('violation_type', DB::raw('count(*) as total'))
                ->groupBy('violation_type');

            if ($user?->hasRole('admin')) {
                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                if ($subCityId) {
                    $query->where('sub_city_id', $subCityId);
                }
            } elseif ($user?->hasRole('woreda_coordinator')) {
                $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                if ($woredaId) {
                    $query->where('woreda_id', $woredaId);
                }
            }

            $data = $query->get()->sortByDesc('total');

            $labels = [];
            $counts = [];
            $map = AwarenessEngagement::violationLabels();

            foreach ($data as $row) {
                $name = $map[$row->violation_type] ?? ucfirst(str_replace('_', ' ', $row->violation_type));
                $labels[] = __($name);
                $counts[] = $row->total;
            }

            return [
                'datasets' => [
                    [
                        'label' => __('Number of Interventions'),
                        'data' => $counts,
                        'backgroundColor' => '#ef4444',
                    ],
                ],
                'labels' => $labels,
            ];
        });
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
