<?php

namespace App\Filament\Pages;

use App\Support\Filament\PanelAccess;
use App\Filament\Widgets\AwarenessStatsOverview;
use App\Filament\Widgets\EngagementByTypeChart;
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

    public function getHeading(): string
    {
        $user = PanelAccess::user();

        if (! $user) {
            return 'ዳሽቦርድ';
        }

        if (PanelAccess::hasRole('admin')) {
            return 'የአስተዳዳሪ ዳሽቦርድ (Admin Dashboard)';
        }

        if (PanelAccess::hasRole('supervisor')) {
            return 'የተቆጣጣሪ ዳሽቦርድ (Supervisor Dashboard)';
        }

        if (PanelAccess::hasRole('officer')) {
            return 'የደንብ አስከባሪ ዳሽቦርድ (Officer Dashboard)';
        }

        $role = $user->getRoleNames()->first();

        return $role ? ucfirst(str_replace('_', ' ', $role)) . ' Dashboard' : 'ዳሽቦርድ';
    }

    public function getSubheading(): ?string
    {
        return 'የተቀናጀ የደንብ ማስከበር ባለስልጣን አስተዳደር መቆጣጠሪያ ማዕከል';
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
