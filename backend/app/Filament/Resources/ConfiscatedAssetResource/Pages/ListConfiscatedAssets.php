<?php

namespace App\Filament\Resources\ConfiscatedAssetResource\Pages;

use App\Filament\Resources\ConfiscatedAssetResource;
use App\Models\ConfiscatedAsset;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ListRecords\Tab;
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
        $baseQuery = fn () => static::$resource::getEloquentQuery();

        return [
            'all' => Tab::make(__('All Assets'))
                ->badge(fn () => $baseQuery()->count()),

            'seized' => Tab::make(__('Seized'))
                ->icon('heroicon-o-hand-raised')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'seized'))
                ->badge(fn () => $baseQuery()->where('status', 'seized')->count())
                ->badgeColor('danger'),

            'handed_over' => Tab::make(__('Handed Over'))
                ->icon('heroicon-o-arrow-right-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'handed_over'))
                ->badge(fn () => $baseQuery()->where('status', 'handed_over')->count())
                ->badgeColor('warning'),

            'estimated' => Tab::make(__('Estimated'))
                ->icon('heroicon-o-calculator')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'estimated'))
                ->badge(fn () => $baseQuery()->where('status', 'estimated')->count())
                ->badgeColor('info'),

            'transferred' => Tab::make(__('Transferred'))
                ->icon('heroicon-o-truck')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'transferred'))
                ->badge(fn () => $baseQuery()->where('status', 'transferred')->count())
                ->badgeColor('info'),

            'overdue' => Tab::make(__('⚠ Overdue Transfer'))
                ->icon('heroicon-o-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereNotNull('transfer_deadline')
                    ->whereNull('transferred_date')
                    ->where('transfer_deadline', '<', now()->toDateString())
                )
                ->badge(fn () => $baseQuery()
                    ->whereNotNull('transfer_deadline')
                    ->whereNull('transferred_date')
                    ->where('transfer_deadline', '<', now()->toDateString())
                    ->count()
                )
                ->badgeColor('danger'),

            'sold' => Tab::make(__('Sold'))
                ->icon('heroicon-o-banknotes')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'sold'))
                ->badge(fn () => $baseQuery()->where('status', 'sold')->count())
                ->badgeColor('success'),

            'disposed' => Tab::make(__('Disposed'))
                ->icon('heroicon-o-trash')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'disposed'))
                ->badge(fn () => $baseQuery()->where('status', 'disposed')->count())
                ->badgeColor('gray'),
        ];
    }
}
