<?php

namespace App\Filament\Resources\ViolationRecordResource\RelationManagers;

use App\Models\SubCity;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ConfiscatedAssetsRelationManager extends RelationManager
{
    protected static string $relationship = 'confiscatedAssets';

    protected static ?string $recordTitleAttribute = 'description';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\TextInput::make('description')
                ->label(__('Asset Description'))
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('quantity')
                ->label(__('Quantity'))
                ->numeric()
                ->default(1)
                ->minValue(1)
                ->required(),
            Forms\Components\TextInput::make('unit')
                ->label(__('Unit'))
                ->maxLength(30),
            Forms\Components\Toggle::make('is_perishable')
                ->label(__('Perishable'))
                ->default(false),
            Forms\Components\TextInput::make('seizure_receipt_number')
                ->label(__('Seizure Receipt #'))
                ->maxLength(50),
            Forms\Components\DatePicker::make('seized_date')
                ->label(__('Seized Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->default(now())
                ->required(),
            Forms\Components\Select::make('seized_by')
                ->label(__('Seized By'))
                ->options(User::pluck('name', 'id'))
                ->searchable()
                ->default(auth()->id())
                ->required(),
            Forms\Components\Select::make('status')
                ->label(__('Status'))
                ->options(function (Get $get, ?Model $record) {
                    $all = [
                        'seized' => __('Seized'),
                        'handed_over' => __('Handed Over'),
                        'estimated' => __('Estimated'),
                        'transferred' => __('Transferred'),
                        'sold' => __('Sold'),
                        'disposed' => __('Disposed'),
                    ];

                    // New assets always start at 'seized'.
                    if (! $record) {
                        return ['seized' => $all['seized']];
                    }

                    $order = array_keys($all);
                    $currentIndex = array_search($record->status, $order);

                    if ($currentIndex === false) {
                        return $all;
                    }

                    return array_slice($all, $currentIndex, null, true);
                })
                ->default('seized')
                ->required()
                ->live(),

            // Handover fields
            Forms\Components\DatePicker::make('handover_date')
                ->label(__('Handover Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->visible(fn (Get $get) => in_array($get('status'), ['handed_over', 'estimated', 'transferred', 'sold', 'disposed'])),
            Forms\Components\Select::make('received_by')
                ->label(__('Received By'))
                ->options(User::pluck('name', 'id'))
                ->searchable()
                ->visible(fn (Get $get) => in_array($get('status'), ['handed_over', 'estimated', 'transferred', 'sold', 'disposed'])),

            Forms\Components\DatePicker::make('transfer_deadline')
                ->label(__('Transfer Deadline (3 days)'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->visible(fn (Get $get) => in_array($get('status'), ['handed_over', 'estimated', 'transferred', 'sold', 'disposed'])),

            // Estimation fields
            Forms\Components\TextInput::make('estimated_value')
                ->label(__('Estimated Value (Birr)'))
                ->numeric()
                ->prefix('ETB')
                ->minValue(0)
                ->visible(fn (Get $get) => in_array($get('status'), ['estimated', 'transferred', 'sold', 'disposed'])),
            Forms\Components\DatePicker::make('estimation_date')
                ->label(__('Estimation Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->default(now())
                ->visible(fn (Get $get) => in_array($get('status'), ['estimated', 'transferred', 'sold', 'disposed'])),

            // Transfer fields
            Forms\Components\DatePicker::make('transferred_date')
                ->label(__('Transfer Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->visible(fn (Get $get) => in_array($get('status'), ['transferred', 'sold'])),
            Forms\Components\Select::make('transferred_to_sub_city_id')
                ->label(__('Transferred to Sub City'))
                ->options(SubCity::pluck('name_am', 'id'))
                ->searchable()
                ->visible(fn (Get $get) => in_array($get('status'), ['transferred', 'sold'])),

            // Sale fields
            Forms\Components\DatePicker::make('sold_date')
                ->label(__('Sold Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->default(now())
                ->visible(fn (Get $get) => $get('status') === 'sold'),
            Forms\Components\TextInput::make('sold_amount')
                ->label(__('Sold Amount (Birr)'))
                ->numeric()
                ->prefix('ETB')
                ->minValue(0.01)
                ->required(fn (Get $get) => $get('status') === 'sold')
                ->visible(fn (Get $get) => $get('status') === 'sold')
                ->live()
                ->afterStateUpdated(function (Set $set, $state) {
                    if ($state) {
                        $set('authority_share', round((float) $state * 0.60, 2));
                        $set('city_finance_share', round((float) $state * 0.40, 2));
                    }
                }),
            Forms\Components\TextInput::make('authority_share')
                ->label(__('Authority Share (60%)'))
                ->numeric()
                ->prefix('ETB')
                ->disabled()
                ->dehydrated()
                ->visible(fn (Get $get) => $get('status') === 'sold'),
            Forms\Components\TextInput::make('city_finance_share')
                ->label(__('City Finance (40%)'))
                ->numeric()
                ->prefix('ETB')
                ->disabled()
                ->dehydrated()
                ->visible(fn (Get $get) => $get('status') === 'sold'),

            // Disposal fields
            Forms\Components\DatePicker::make('disposed_date')
                ->label(__('Disposed Date'))
                ->ethiopic()
                ->firstDayOfWeek(1)
                ->closeOnDateSelection()
                ->default(now())
                ->visible(fn (Get $get) => $get('status') === 'disposed'),
            Forms\Components\TextInput::make('disposal_reason')
                ->label(__('Disposal Reason'))
                ->visible(fn (Get $get) => $get('status') === 'disposed'),

            Forms\Components\Textarea::make('notes')
                ->label(__('Notes'))
                ->maxLength(5000)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('description')
                    ->label(__('Description'))
                    ->searchable()
                    ->wrap()
                    ->limit(50),
                Tables\Columns\TextColumn::make('quantity')
                    ->label(__('Qty')),
                Tables\Columns\TextColumn::make('estimated_value')
                    ->label(__('Value'))
                    ->money('ETB'),
                Tables\Columns\TextColumn::make('seized_date')
                    ->label(__('Seized'))
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_perishable')
                    ->label(__('Perish.'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'seized' => __('Seized'),
                        'handed_over' => __('Handed Over'),
                        'estimated' => __('Estimated'),
                        'transferred' => __('Transferred'),
                        'sold' => __('Sold'),
                        'disposed' => __('Disposed'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'seized' => 'danger',
                        'handed_over' => 'warning',
                        'estimated' => 'info',
                        'transferred' => 'info',
                        'sold' => 'success',
                        'disposed' => 'secondary',
                        default => 'secondary',
                    }),
                Tables\Columns\TextColumn::make('sold_amount')
                    ->label(__('Sold'))
                    ->money('ETB')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('seized_date', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label(__('Seize Asset'))
                    ->visible(fn () => auth()->user()?->hasRole('admin')
                        || auth()->user()?->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])
                        || auth()->user()?->can('seize_assets')
                        || auth()->user()?->can('manage_penalty_action')),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn () => auth()->user()?->hasRole('admin')
                        || auth()->user()?->hasRole('supervisor')
                        || auth()->user()?->can('manage_confiscated_assets')
                        || auth()->user()?->can('manage_penalty_action')),
                DeleteAction::make()
                    ->visible(fn () => auth()->user()?->hasRole('admin')
                        || auth()->user()?->can('manage_penalty_action')),
            ]);
    }
}
