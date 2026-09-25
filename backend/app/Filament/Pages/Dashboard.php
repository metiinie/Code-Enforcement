<?php

namespace App\Filament\Pages;

use App\Support\Filament\PanelAccess;
use App\Filament\Widgets\AwarenessStatsOverview;
use App\Filament\Widgets\EngagementByTypeChart;
use App\Filament\Widgets\LatestComplaintsWidget;
use App\Filament\Widgets\LatestEngagementsWidget;
use App\Filament\Widgets\OfficerActionSummaryWidget;
use App\Filament\Widgets\ViolationHeatmapWidget;
use App\Widgets\CaseManagementWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public static function getNavigationLabel(): string
    {
        return __('Dashboard');
    }

    public function getHeading(): string
    {
        $user = PanelAccess::user();

        if (! $user) {
            return __('Dashboard');
        }

        if (PanelAccess::hasRole('super_admin')) {
            return __('Super Admin Dashboard');
        }

        if (PanelAccess::hasRole('admin')) {
            return __('Subcity Admin Dashboard');
        }

        if (PanelAccess::hasRole('supervisor')) {
            return __('Supervisor Dashboard');
        }

        if (PanelAccess::hasAnyRole(['officer', 'field_officer', 'enforcement_officer'])) {
            return __('Officer Dashboard');
        }

        $role = $user->getRoleNames()->first();

        return $role ? ucfirst(str_replace('_', ' ', $role)) . ' ' . __('Dashboard') : __('Dashboard');
    }

    public function getSubheading(): ?string
    {
        return __('Integrated Law Enforcement Authority Command Center');
    }

    public function getWidgets(): array
    {
        $widgets = [
            AccountWidget::class,
        ];

        if (AwarenessStatsOverview::canView()) {
            $widgets[] = AwarenessStatsOverview::class;
        }

        if (CaseManagementWidget::canView()) {
            $widgets[] = CaseManagementWidget::class;
        }

        if (LatestComplaintsWidget::canView()) {
            $widgets[] = LatestComplaintsWidget::class;
        }

        if (OfficerActionSummaryWidget::canView()) {
            $widgets[] = OfficerActionSummaryWidget::class;
        }

        if (ViolationHeatmapWidget::canView()) {
            $widgets[] = ViolationHeatmapWidget::class;
        }

        if (EngagementByTypeChart::canView()) {
            $widgets[] = EngagementByTypeChart::class;
        }

        if (LatestEngagementsWidget::canView()) {
            $widgets[] = LatestEngagementsWidget::class;
        }

        return $widgets;
    }

    public function getColumns(): int | array
    {
        return [
            'md' => 2,
            'xl' => 2,
        ];
    }
}
