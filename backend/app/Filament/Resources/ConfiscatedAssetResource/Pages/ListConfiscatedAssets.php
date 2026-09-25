<?php

namespace App\Filament\Resources\ConfiscatedAssetResource\Pages;

use App\Filament\Resources\ConfiscatedAssetResource;
use App\Models\ConfiscatedAsset;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListConfiscatedAssets extends ListRecords
{
    protected static string $resource = ConfiscatedAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('Register Asset')),
        ];
    }

    public function getTabs(): array
    {
        $user = auth()->user();
        $counts = cache()->remember('confiscated_assets_tab_counts_' . ($user?->id ?? 'guest'), 30, function () use ($user) {
            $query = ConfiscatedAsset::query();
            if ($user && ! $user->hasAnyRole(['super_admin']) && ! $user->can('manage_penalty_action')) {
                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                if ($subCityId) {
                    $query->whereHas('violationRecord', fn ($q) => $q->where('sub_city_id', $subCityId));
                }
            }
            $statusCounts = (clone $query)->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status')->all();
            $overdueCount = (clone $query)
                ->whereNotNull('transfer_deadline')
                ->whereNull('transferred_date')
                ->where('transfer_deadline', '<', now()->toDateString())
                ->count();

            return [
                'total' => array_sum($statusCounts),
                'seized' => $statusCounts['seized'] ?? 0,
                'handed_over' => $statusCounts['handed_over'] ?? 0,
                'estimated' => $statusCounts['estimated'] ?? 0,
                'transferred' => $statusCounts['transferred'] ?? 0,
                'sold' => $statusCounts['sold'] ?? 0,
                'disposed' => $statusCounts['disposed'] ?? 0,
                'overdue' => $overdueCount,
            ];
        });

        return [
            'all' => Tab::make(__('All Assets'))
                ->badge($counts['total'] ?? 0),

            'seized' => Tab::make(__('Seized'))
                ->icon('heroicon-o-hand-raised')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'seized'))
                ->badge($counts['seized'] ?? 0)
                ->badgeColor('danger'),

            'handed_over' => Tab::make(__('Handed Over'))
                ->icon('heroicon-o-arrow-right-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'handed_over'))
                ->badge($counts['handed_over'] ?? 0)
                ->badgeColor('warning'),

            'estimated' => Tab::make(__('Estimated'))
                ->icon('heroicon-o-calculator')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'estimated'))
                ->badge($counts['estimated'] ?? 0)
                ->badgeColor('info'),

            'transferred' => Tab::make(__('Transferred'))
                ->icon('heroicon-o-truck')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'transferred'))
                ->badge($counts['transferred'] ?? 0)
                ->badgeColor('info'),

            'overdue' => Tab::make(__('⚠ Overdue Transfer'))
                ->icon('heroicon-o-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereNotNull('transfer_deadline')
                    ->whereNull('transferred_date')
                    ->where('transfer_deadline', '<', now()->toDateString())
                )
                ->badge($counts['overdue'] ?? 0)
                ->badgeColor('danger'),

            'sold' => Tab::make(__('Sold'))
                ->icon('heroicon-o-banknotes')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'sold'))
                ->badge($counts['sold'] ?? 0)
                ->badgeColor('success'),

            'disposed' => Tab::make(__('Disposed'))
                ->icon('heroicon-o-trash')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'disposed'))
                ->badge($counts['disposed'] ?? 0)
                ->badgeColor('gray'),
        ];
    }
}
