<?php

namespace App\Intelligence;

use App\Models\AwarenessEngagement;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class StrategyReachTable extends BaseWidget
{
    protected static ?int $sort = 3;
    protected ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        return true;
    }

    protected function getTableHeading(): ?string
    {
        return __('Strategy Reach Analysis');
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();

        // Build the raw subquery
        $sub = DB::table('awareness_engagements')
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->select([
                'engagement_type',
                DB::raw("SUM(CASE WHEN engagement_type = 'house_to_house' THEN 1 ELSE (COALESCE(headcount,0) + COALESCE(org_headcount_male,0) + COALESCE(org_headcount_female,0)) END) as total_reach"),
                DB::raw("COUNT(*) as session_count"),
                DB::raw("MAX(id) as id"),
            ])
            ->groupBy('engagement_type');

        // Scope by role
        if ($user->hasRole('admin')) {
            $sub->where('sub_city_id', \App\Helpers\JurisdictionHelper::getSubCityId($user));
        } elseif ($user->hasRole('woreda_coordinator')) {
            $sub->where('woreda_id', \App\Helpers\JurisdictionHelper::getWoredaId($user));
        } elseif ($user->hasAnyRole(['field_officer', 'paramilitary'])) {
            $sub->where('created_by', $user->id);
        }

        $query = AwarenessEngagement::withoutGlobalScopes()
            ->fromSub($sub, 'awareness_engagements');

        return $table
            ->query($query)
            ->columns([
                Tables\Columns\TextColumn::make('engagement_type')
                    ->label(__('Strategy'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match($state) {
                        'coffee_ceremony' => __('Coffee Ceremony'),
                        'house_to_house'  => __('House to House'),
                        'organization'    => __('Organization'),
                        default           => ucfirst(str_replace('_', ' ', $state ?? '')),
                    })
                    ->color(fn ($state) => match($state) {
                        'coffee_ceremony' => 'warning',
                        'house_to_house'  => 'info',
                        'organization'    => 'success',
                        default           => 'gray',
                    }),

                Tables\Columns\TextColumn::make('session_count')
                    ->label(__('Sessions'))
                    ->numeric()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('total_reach')
                    ->label(__('Citizens Reached'))
                    ->numeric()
                    ->alignRight()
                    ->weight(\Filament\Support\Enums\FontWeight::Bold),

                Tables\Columns\TextColumn::make('avg_reach')
                    ->label(__('Avg. Reach/Session'))
                    ->state(fn ($record) => $record->session_count > 0 ? round($record->total_reach / $record->session_count, 1) : 0)
                    ->numeric()
                    ->alignRight()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('id')->hidden(),
            ])
            ->defaultSort('total_reach', 'desc')
            ->paginated(false)
            ->striped();
    }
}