<?php

namespace App\Filament\Resources\CampaignResource\RelationManagers;

use App\Models\AwarenessEngagement;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class EngagementsRelationManager extends RelationManager
{
    protected static string $relationship = 'engagements';

    protected static ?string $recordTitleAttribute = 'engagement_code';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Engagement Logs');
    }

    public static function getModelLabel(): string
    {
        return __('Engagement Log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Engagement Logs');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('engagement_code')
                    ->label(__('Code'))
                    ->searchable()
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('engagement_type')
                    ->label(__('Strategy'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'house_to_house'  => __('House to House'),
                        'coffee_ceremony' => __('Coffee Ceremony'),
                        'organization'    => __('Organization'),
                        default           => $state ? ucfirst(str_replace('_', ' ', $state)) : '—',
                    })
                    ->color(fn ($state) => match ($state) {
                        'house_to_house'  => 'info',
                        'coffee_ceremony' => 'warning',
                        'organization'    => 'success',
                        default           => 'gray',
                    }),

                Tables\Columns\TextColumn::make('violation_type')
                    ->label(__('Violation Type'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => AwarenessEngagement::violationLabels()[$state] ?? ucfirst(str_replace('_', ' ', $state ?? '')))
                    ->color('primary')
                    ->limit(24),

                Tables\Columns\TextColumn::make('woreda.name_am')
                    ->label(__('Woreda'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('reach')
                    ->label(__('Citizens Reached'))
                    ->state(function (AwarenessEngagement $record): int {
                        if ($record->engagement_type === 'house_to_house') {
                            return 1;
                        }
                        if ($record->engagement_type === 'coffee_ceremony') {
                            return (int) ($record->headcount ?? 0);
                        }
                        if ($record->engagement_type === 'organization') {
                            return (int) (($record->org_headcount_male ?? 0) + ($record->org_headcount_female ?? 0));
                        }
                        return 0;
                    })
                    ->numeric()
                    ->alignRight()
                    ->weight(\Filament\Support\Enums\FontWeight::Bold),

                Tables\Columns\TextColumn::make('createdBy.name')
                    ->label(__('Created By'))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'draft'     => __('Draft'),
                        'submitted' => __('Pending Review'),
                        'approved'  => __('Approved'),
                        'rejected'  => __('Rejected'),
                        default     => ucfirst($state ?? ''),
                    })
                    ->color(fn ($state) => match ($state) {
                        'draft'     => 'gray',
                        'submitted' => 'warning',
                        'approved'  => 'success',
                        'rejected'  => 'danger',
                        default     => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('session_datetime')
                    ->label(__('Date & Time'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('engagement_type')
                    ->label(__('Strategy'))
                    ->options([
                        'house_to_house'  => __('House to House'),
                        'coffee_ceremony' => __('Coffee Ceremony'),
                        'organization'    => __('Organization'),
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'draft'     => __('Draft'),
                        'submitted' => __('Pending Review'),
                        'approved'  => __('Approved'),
                        'rejected'  => __('Rejected'),
                    ]),
            ])
            ->actions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.awareness-engagements.view', $record)),
            ])
            ->defaultSort('session_datetime', 'desc')
            ->striped();
    }
}
