<?php

namespace App\Filament\Widgets;

use App\Models\VolunteerTip;
use App\Models\ConfiscatedAsset;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OfficerActionSummaryWidget extends BaseWidget
{
    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = 'full';
    protected int | array | null $columns = 4;
    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return auth()->check() && auth()->user()->hasAnyRole(['super_admin', 'admin', 'supervisor', 'officer', 'field_officer', 'enforcement_officer']);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $cacheKey = \App\Services\Cache\WidgetCacheManager::key(
            'widget_officer_action_summary',
            'officer_actions',
            $user?->id,
            $user?->getRoleNames()->toArray() ?? []
        );

        return cache()->remember($cacheKey, 60, function () use ($user) {
            $tipQuery = VolunteerTip::query();

            if ($user?->hasRole('admin')) {
                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                if ($subCityId) {
                    $tipQuery->where('sub_city_id', $subCityId);
                }
            } elseif ($user?->hasRole('woreda_coordinator')) {
                $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                if ($woredaId) {
                    $tipQuery->where('woreda_id', $woredaId);
                }
            } elseif ($user?->hasAnyRole(['field_officer', 'officer', 'enforcement_officer'])) {
                // Enforcement officers see tips in their assigned jurisdiction
                $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                if ($woredaId) {
                    $tipQuery->where('woreda_id', $woredaId);
                } else {
                    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                    $tipQuery->where('sub_city_id', $subCityId);
                }
            }

            $financialPenalties = (clone $tipQuery)->where('action_taken', 'financial_penalty')->count();
            $formalWarnings = (clone $tipQuery)->where('action_taken', 'formal_warning')->count();
            $pendingActions = (clone $tipQuery)->where('status', 'verified')->whereNull('action_taken')->count();

            return [
                Stat::make('Financial Penalties (የገንዘብ ቅጣት)', $financialPenalties)
                    ->description('Fines issued based on tips')
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->color('danger'),

                Stat::make('Formal Warnings (ማስጠንቀቂያ)', $formalWarnings)
                    ->description('Official warnings issued')
                    ->descriptionIcon('heroicon-m-exclamation-triangle')
                    ->color('warning'),

                Stat::make('Pending Enforcement (ውሳኔ የሚጠብቁ)', $pendingActions)
                    ->description('Verified tips awaiting officer action')
                    ->descriptionIcon('heroicon-m-clock')
                    ->color('primary'),
            ];
        });
    }
}
