<?php

namespace App\Filament\Widgets;

use App\Helpers\JurisdictionHelper;
use App\Models\ConfiscatedAsset;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AssetManagementOverviewWidget extends BaseWidget
{
    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = 'full';
    protected int | array | null $columns = 4;
    protected static ?int $sort = 6;

    public static function canView(): bool
    {
        $user = auth()->user();
        return $user && (
            $user->hasAnyRole(['super_admin', 'admin', 'supervisor'])
            || $user->can('manage_confiscated_assets')
            || $user->can('manage_penalty_action')
        );
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $cacheKey = \App\Services\Cache\WidgetCacheManager::key(
            'widget_asset_mgmt_overview',
            'asset_overview',
            $user?->id,
            $user?->getRoleNames()->toArray() ?? []
        );

        return cache()->remember($cacheKey, 60, function () use ($user) {
            $query = ConfiscatedAsset::query();

            // Jurisdiction scoping
            if ($user && ! $user->hasAnyRole(['super_admin']) && ! $user->can('manage_penalty_action')) {
                if ($user->hasRole('admin')) {
                    $subCityId = JurisdictionHelper::getSubCityId($user);
                    if ($subCityId) {
                        $query->whereHas('violationRecord', fn ($q) => $q->where('sub_city_id', $subCityId));
                    }
                } elseif ($user->hasRole('supervisor')) {
                    $subCityId = JurisdictionHelper::getSubCityId($user);
                    if ($subCityId) {
                        $query->whereHas('violationRecord', fn ($q) => $q->where('sub_city_id', $subCityId));
                    }
                }
            }

            $totalActive = (clone $query)->whereNotIn('status', ['sold', 'disposed'])->count();
            $totalValue = (clone $query)->whereNotIn('status', ['disposed'])->sum('estimated_value');
            $overdueCount = (clone $query)
                ->whereNotNull('transfer_deadline')
                ->whereNull('transferred_date')
                ->where('transfer_deadline', '<', now()->toDateString())
                ->count();
            $totalRevenue = (clone $query)->where('status', 'sold')->sum('sold_amount');
            $authorityRevenue = (clone $query)->where('status', 'sold')->sum('authority_share');
            $cityRevenue = (clone $query)->where('status', 'sold')->sum('city_finance_share');

            return [
                Stat::make(__('Active Seized Items'), $totalActive)
                    ->description(__('Assets in seizure → transfer pipeline'))
                    ->descriptionIcon('heroicon-m-archive-box')
                    ->color('danger'),

                Stat::make(__('Inventory Value'), 'ETB ' . number_format((float) $totalValue, 0))
                    ->description(__('Total estimated value of held assets'))
                    ->descriptionIcon('heroicon-m-currency-dollar')
                    ->color('warning'),

                Stat::make(__('Overdue Transfers'), $overdueCount)
                    ->description($overdueCount > 0 ? __('Past 3-day deadline — action required!') : __('All transfers on schedule'))
                    ->descriptionIcon($overdueCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                    ->color($overdueCount > 0 ? 'danger' : 'success'),

                Stat::make(__('Revenue Collected'), 'ETB ' . number_format((float) $totalRevenue, 0))
                    ->description(__('Authority: ETB ' . number_format((float) $authorityRevenue, 0) . ' | City: ETB ' . number_format((float) $cityRevenue, 0)))
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->color('success'),
            ];
        });
    }
}
