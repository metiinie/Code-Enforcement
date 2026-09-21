<?php

namespace App\Filament\Resources\AwarenessEngagementResource\RelationManagers;

use App\Models\AwarenessEngagement;
use App\Models\VolunteerTip;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class VolunteerTipsRelationManager extends RelationManager
{
    protected static string $relationship = 'volunteerTips';

    protected static ?string $recordTitleAttribute = 'tip_code';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Volunteer Tips');
    }

    public static function getModelLabel(): string
    {
        return __('Volunteer Tip');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Volunteer Tips');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tip_code')
                    ->label(__('Tip Code'))
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                Tables\Columns\TextColumn::make('suspect_name')
                    ->label(__('Suspect / Entity'))
                    ->default(__('Unknown / Not stated'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('violation_type')
                    ->label(__('Violation Type'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => AwarenessEngagement::violationLabels()[$state] ?? ucfirst(str_replace('_', ' ', $state ?? '')))
                    ->color('danger')
                    ->limit(24),

                Tables\Columns\TextColumn::make('violation_location')
                    ->label(__('Location / Block'))
                    ->limit(24),

                Tables\Columns\TextColumn::make('urgency_level')
                    ->label(__('Urgency'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'immediate' => __('Immediate'),
                        'high'      => __('High'),
                        'medium'    => __('Medium'),
                        'low'       => __('Low'),
                        default     => ucfirst($state ?? ''),
                    })
                    ->color(fn ($state) => match ($state) {
                        'immediate' => 'danger',
                        'high'      => 'warning',
                        'medium'    => 'info',
                        default     => 'gray',
                    }),

                Tables\Columns\TextColumn::make('volunteer_name')
                    ->label(__('Volunteer'))
                    ->formatStateUsing(fn ($record) => $record->is_anonymous ? __('Anonymous') : ($record->volunteer_name ?: __('Anonymous'))),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pending'       => __('Pending'),
                        'verified'      => __('Verified'),
                        'investigating' => __('Investigating'),
                        'action_taken'  => __('Action Taken'),
                        'false_report'  => __('Dismissed'),
                        default         => ucfirst(str_replace('_', ' ', $state ?? '')),
                    })
                    ->color(fn ($state) => match ($state) {
                        'pending'       => 'warning',
                        'verified'      => 'info',
                        'investigating' => 'primary',
                        'action_taken'  => 'success',
                        'false_report'  => 'danger',
                        default         => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('reported_date')
                    ->label(__('Reported Date'))
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'pending'       => __('Pending'),
                        'verified'      => __('Verified'),
                        'investigating' => __('Investigating'),
                        'action_taken'  => __('Action Taken'),
                        'false_report'  => __('Dismissed'),
                    ]),
            ])
            ->actions([])
            ->defaultSort('reported_date', 'desc')
            ->striped();
    }
}
