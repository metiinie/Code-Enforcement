<?php

namespace App\Intelligence;

use App\Models\AwarenessEngagement;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class StrategyEfficiencyVisual extends ChartWidget
{
    protected static bool $isLazy = false;
    protected static ?int $sort = 2;
    protected ?string $maxHeight = '280px';
    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('Awareness Strategy Reach Distribution');
    }

    public static function canView(): bool
    {
        return true;
    }

    protected function getData(): array
    {
        $user = auth()->user();
        $query = AwarenessEngagement::where('status', 'approved');

        if ($user->hasRole('admin')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $query->where('sub_city_id', $subCityId);
        } elseif ($user->hasRole('woreda_coordinator')) {
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
            $query->where('woreda_id', $woredaId);
        } elseif ($user->hasAnyRole(['field_officer', 'paramilitary'])) {
            $query->where('created_by', $user->id);
        }

        $data = $query->select(
            'engagement_type',
            DB::raw("SUM(CASE WHEN engagement_type = 'house_to_house' THEN 1 ELSE (COALESCE(headcount,0) + COALESCE(org_headcount_male,0) + COALESCE(org_headcount_female,0)) END) as total")
        )
        ->groupBy('engagement_type')
        ->pluck('total', 'engagement_type')
        ->toArray();

        // Ensure all 3 types exist in chart even if 0
        $allTypes = [
            'house_to_house'  => __('House to House'),
            'coffee_ceremony' => __('Coffee Ceremony'),
            'organization'    => __('Organization'),
        ];

        $labels = [];
        $values = [];

        foreach ($allTypes as $key => $label) {
            $labels[] = $label;
            $values[] = (int) ($data[$key] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label'           => __('Citizens Reached'),
                    'data'            => $values,
                    'backgroundColor' => ['#0284c7', '#d97706', '#059669'], // Sky, Amber, Emerald
                    'borderColor'     => ['#0369a1', '#b45309', '#047857'],
                    'borderWidth'     => 2,
                    'hoverOffset'     => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}