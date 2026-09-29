<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConfiscatedAssetResource\Pages;
use App\Helpers\JurisdictionHelper;
use App\Models\ConfiscatedAsset;
use App\Models\SubCity;
use App\Models\User;
use App\Filament\Exports\ConfiscatedAssetExporter;
use App\Models\ViolationRecord;
use Filament\Actions;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Forms;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ConfiscatedAssetResource extends Resource
{
    protected static ?string $model = ConfiscatedAsset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Illegal Asset Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Confiscated Assets');
    }

    public static function getModelLabel(): string
    {
        return __('Confiscated Asset');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Confiscated Assets');
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        return cache()->remember('confiscated_assets_urgent_count_' . $user->id, 60, function () use ($user) {
            $query = ConfiscatedAsset::query();
            if (! $user->hasAnyRole(['super_admin']) && ! $user->can('manage_penalty_action')) {
                $subCityId = JurisdictionHelper::getSubCityId($user);
                if ($subCityId) {
                    $query->whereHas('violationRecord', fn ($q) => $q->where('sub_city_id', $subCityId));
                }
            }

            $urgent = $query->where(function (Builder $q) {
                // Newly seized needing handover
                $q->where('status', 'seized')
                  // OR overdue transfer (past 3-day deadline)
                  ->orWhere(function (Builder $sub) {
                      $sub->whereNotNull('transfer_deadline')
                          ->whereNull('transferred_date')
                          ->where('transfer_deadline', '<', now()->toDateString());
                  });
            })->count();

            return $urgent > 0 ? (string) $urgent : null;
        });
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    // ──────────────────────────────────────────────────
    //  FORM — Asset Registration & Full Lifecycle Edit
    // ──────────────────────────────────────────────────

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([

            // ── Section 1: Asset Registration (Activity 1) ──────────
            Section::make(__('Asset Registration'))
                ->description(__('Record confiscated illegal asset details. Each asset receives a unique ID upon registration.'))
                ->icon('heroicon-o-document-plus')
                ->schema([
                    Forms\Components\Select::make('violation_record_id')
                        ->label(__('Violation Record'))
                        ->relationship(
                            name: 'violationRecord',
                            titleAttribute: 'id',
                            modifyQueryUsing: fn (Builder $query) => $query->with(['violator', 'violationType'])->latest('id')->limit(50)
                        )
                        ->getOptionLabelFromRecordUsing(fn (ViolationRecord $record): string =>
                            "VR-{$record->id} — " . ($record->violator?->full_name_am ?: ($record->violator?->full_name_en ?: __('Unknown'))) . ' (' . ($record->violationType?->display_name ?? '') . ')'
                        )
                        ->getSearchResultsUsing(function (string $search) {
                            $cleanSearch = trim(preg_replace('/^VR-?/i', '', $search));

                            return ViolationRecord::query()
                                ->with(['violator', 'violationType'])
                                ->where(function (Builder $query) use ($search, $cleanSearch) {
                                    if (is_numeric($cleanSearch)) {
                                        $query->orWhere('id', (int) $cleanSearch);
                                    }
                                    $query->orWhereHas('violator', function (Builder $q) use ($search) {
                                        $q->where('full_name_am', 'like', "%{$search}%")
                                          ->orWhere('full_name_en', 'like', "%{$search}%")
                                          ->orWhere('phone', 'like', "%{$search}%")
                                          ->orWhere('id_number', 'like', "%{$search}%");
                                    })->orWhereHas('violationType', function (Builder $q) use ($search) {
                                        $q->where('name_am', 'like', "%{$search}%")
                                          ->orWhere('name_en', 'like', "%{$search}%")
                                          ->orWhere('code', 'like', "%{$search}%");
                                    });
                                })
                                ->latest('id')
                                ->limit(50)
                                ->get()
                                ->mapWithKeys(fn (ViolationRecord $record) => [
                                    $record->id => "VR-{$record->id} — " . ($record->violator?->full_name_am ?: ($record->violator?->full_name_en ?: __('Unknown'))) . ' (' . ($record->violationType?->display_name ?? '') . ')'
                                ])
                                ->toArray();
                        })
                        ->searchable()
                        ->preload()
                        ->searchDebounce(200)
                        ->searchPrompt(__('Search by VR #, violator name, phone, or violation type...'))
                        ->searchingMessage(__('Searching violation records...'))
                        ->required(),
                    Forms\Components\TextInput::make('description')
                        ->label(__('Asset Description'))
                        ->helperText(__('Detailed description of the confiscated item'))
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
                        ->placeholder(__('pcs, kg, lot, etc.'))
                        ->maxLength(30),
                    Forms\Components\Toggle::make('is_perishable')
                        ->label(__('Perishable Item'))
                        ->helperText(__('Perishable items are fast-tracked for same-day sale. Non-perishable items have a 3-day transfer deadline.'))
                        ->default(false)
                        ->inline(false),
                    Forms\Components\TextInput::make('seizure_receipt_number')
                        ->label(__('Seizure Receipt Number'))
                        ->helperText(__('Unique receipt number for chain of custody'))
                        ->maxLength(50),
                    Forms\Components\DatePicker::make('seized_date')
                        ->label(__('Seized Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection()
                        ->default(now())
                        ->required(),
                    Forms\Components\Select::make('seized_by')
                        ->label(__('Seized By (Field Officer)'))
                        ->options(fn () => cache()->remember('field_officers_options', 300, fn () => User::role(['field_officer', 'enforcement_officer', 'officer', 'admin', 'super_admin'])->pluck('name', 'id')))
                        ->searchable()
                        ->preload()
                        ->default(auth()->id())
                        ->required(),
                ])
                ->columns(2),

            // ── Section 2: Asset Status & Lifecycle ──────────
            Section::make(__('Asset Status & Lifecycle'))
                ->description(__('Track asset through: Seized → Handed Over → Estimated → Transferred → Sold / Disposed'))
                ->icon('heroicon-o-arrow-path')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->label(__('Current Status'))
                        ->options(function (Get $get, ?Model $record) {
                            $all = [
                                'seized'      => __('Seized'),
                                'handed_over' => __('Handed Over'),
                                'estimated'   => __('Estimated'),
                                'transferred' => __('Transferred'),
                                'sold'        => __('Sold'),
                                'disposed'    => __('Disposed'),
                            ];

                            // New assets always start at 'seized'
                            if (! $record) {
                                return ['seized' => $all['seized']];
                            }

                            // Only allow forward progression in lifecycle
                            $order = array_keys($all);
                            $currentIndex = array_search($record->status, $order);
                            if ($currentIndex === false) {
                                return $all;
                            }

                            return array_slice($all, $currentIndex, null, true);
                        })
                        ->default('seized')
                        ->required()
                        ->live()
                        ->columnSpanFull(),
                ])
                ->columns(2),

            // ── Section 3: Asset Handover (Activity 2) ──────────
            Section::make(__('Asset Handover'))
                ->description(__('Transfer custody to the responsible department / woreda asset office'))
                ->icon('heroicon-o-arrow-right-circle')
                ->schema([
                    Forms\Components\DatePicker::make('handover_date')
                        ->label(__('Handover Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection(),
                    Forms\Components\Select::make('received_by')
                        ->label(__('Received By (Asset Manager / Storekeeper)'))
                        ->options(fn () => cache()->remember('users_options_simple', 300, fn () => User::pluck('name', 'id')))
                        ->searchable()
                        ->preload(),
                    Forms\Components\DatePicker::make('transfer_deadline')
                        ->label(__('Transfer Deadline'))
                        ->helperText(__('Non-perishable items must be transferred within 3 days of handover.'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection(),
                ])
                ->columns(2)
                ->visible(fn (Get $get) => in_array($get('status'), ['handed_over', 'estimated', 'transferred', 'sold', 'disposed'])),

            // ── Section 4: Asset Estimation (Activity 3) ──────────
            Section::make(__('Asset Estimation'))
                ->description(__('Determine the financial value of the confiscated asset'))
                ->icon('heroicon-o-calculator')
                ->schema([
                    Forms\Components\TextInput::make('estimated_value')
                        ->label(__('Estimated Value (Birr)'))
                        ->numeric()
                        ->prefix('ETB')
                        ->minValue(0),
                    Forms\Components\DatePicker::make('estimation_date')
                        ->label(__('Estimation Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection()
                        ->default(now()),
                ])
                ->columns(2)
                ->visible(fn (Get $get) => in_array($get('status'), ['estimated', 'transferred', 'sold', 'disposed'])),

            // ── Section 5: Asset Transfer (Activity 4) ──────────
            Section::make(__('Asset Transfer'))
                ->description(__('Transfer asset to sub-city treasury / depot for auction'))
                ->icon('heroicon-o-truck')
                ->schema([
                    Forms\Components\DatePicker::make('transferred_date')
                        ->label(__('Transfer Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection(),
                    Forms\Components\Select::make('transferred_to_sub_city_id')
                        ->label(__('Transferred to Sub City'))
                        ->options(fn () => cache()->remember('subcities_options_simple', 3600, fn () => SubCity::pluck('name_am', 'id')))
                        ->searchable()
                        ->preload(),
                ])
                ->columns(2)
                ->visible(fn (Get $get) => in_array($get('status'), ['transferred', 'sold'])),

            // ── Section 6: Asset Sale / Auction (Activity 5) ──────────
            Section::make(__('Asset Sale / Auction'))
                ->description(__('Record auction or sale details. Revenue split: 60% Authority / 40% City Finance (Reg 150/2023 Art. 28)'))
                ->icon('heroicon-o-banknotes')
                ->schema([
                    Forms\Components\DatePicker::make('sold_date')
                        ->label(__('Sold Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection()
                        ->default(now()),
                    Forms\Components\TextInput::make('sold_amount')
                        ->label(__('Sold Amount (Birr)'))
                        ->numeric()
                        ->prefix('ETB')
                        ->minValue(0.01)
                        ->required(fn (Get $get) => $get('status') === 'sold')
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
                        ->dehydrated(),
                    Forms\Components\TextInput::make('city_finance_share')
                        ->label(__('City Finance (40%)'))
                        ->numeric()
                        ->prefix('ETB')
                        ->disabled()
                        ->dehydrated(),
                ])
                ->columns(2)
                ->visible(fn (Get $get) => $get('status') === 'sold'),

            // ── Section 7: Asset Disposal (Activity 6) ──────────
            Section::make(__('Asset Disposal'))
                ->description(__('Record disposal method and reason for assets that cannot be sold'))
                ->icon('heroicon-o-trash')
                ->schema([
                    Forms\Components\DatePicker::make('disposed_date')
                        ->label(__('Disposed Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection()
                        ->default(now()),
                    Forms\Components\TextInput::make('disposal_reason')
                        ->label(__('Disposal Reason / Method'))
                        ->helperText(__('e.g. Destruction, Recycling, Committee Resolution'))
                        ->maxLength(255),
                ])
                ->columns(2)
                ->visible(fn (Get $get) => $get('status') === 'disposed'),

            // ── Notes ──────────
            Section::make(__('Notes'))
                ->schema([
                    Forms\Components\Textarea::make('notes')
                        ->label(__('Additional Notes'))
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    // ──────────────────────────────────────────────────
    //  INFOLIST — View Page
    // ──────────────────────────────────────────────────

    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('Asset Identity'))
                ->icon('heroicon-o-identification')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('id')
                            ->label(__('Asset ID'))
                            ->prefix('AST-')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('seizure_receipt_number')
                            ->label(__('Seizure Receipt #'))
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),
                        TextEntry::make('local_uuid')
                            ->label(__('Local UUID'))
                            ->placeholder('-')
                            ->toggleable(isToggledHiddenByDefault: true),
                    ]),
                ]),

            Section::make(__('Asset Details'))
                ->icon('heroicon-o-cube')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('description')
                            ->label(__('Description'))
                            ->columnSpanFull(),
                        TextEntry::make('quantity')
                            ->label(__('Quantity')),
                        TextEntry::make('unit')
                            ->label(__('Unit'))
                            ->placeholder('-'),
                        IconEntry::make('is_perishable')
                            ->label(__('Perishable'))
                            ->boolean()
                            ->trueIcon('heroicon-o-clock')
                            ->falseIcon('heroicon-o-cube')
                            ->trueColor('danger')
                            ->falseColor('secondary'),
                        TextEntry::make('violationRecord.id')
                            ->label(__('Violation Record'))
                            ->prefix('VR-')
                            ->url(fn ($record) => $record->violation_record_id
                                ? ViolationRecordResource::getUrl('view', ['record' => $record->violation_record_id])
                                : null
                            )
                            ->color('primary'),
                    ]),
                ]),

            Section::make(__('Current Status'))
                ->icon('heroicon-o-signal')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('status')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'seized'      => __('🔴 Seized'),
                                'handed_over' => __('🟡 Handed Over'),
                                'estimated'   => __('🔵 Estimated'),
                                'transferred' => __('🟣 Transferred'),
                                'sold'        => __('🟢 Sold'),
                                'disposed'    => __('⚫ Disposed'),
                                default       => $state,
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'seized'      => 'danger',
                                'handed_over' => 'warning',
                                'estimated'   => 'info',
                                'transferred' => 'info',
                                'sold'        => 'success',
                                'disposed'    => 'secondary',
                                default       => 'secondary',
                            }),
                        TextEntry::make('created_at')
                            ->label(__('Registered'))
                            ->dateTime(),
                        TextEntry::make('updated_at')
                            ->label(__('Last Updated'))
                            ->dateTime(),
                    ]),
                ]),

            Section::make(__('Seizure & Handover'))
                ->icon('heroicon-o-hand-raised')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('seized_date')
                            ->label(__('Seized Date'))
                            ->date(),
                        TextEntry::make('seizedByUser.name')
                            ->label(__('Seized By (Field Officer)'))
                            ->placeholder('-'),
                        TextEntry::make('handover_date')
                            ->label(__('Handover Date'))
                            ->date()
                            ->placeholder(__('Not yet handed over')),
                        TextEntry::make('receivedByUser.name')
                            ->label(__('Received By'))
                            ->placeholder('-'),
                        TextEntry::make('transfer_deadline')
                            ->label(__('Transfer Deadline'))
                            ->date()
                            ->placeholder('-')
                            ->color(fn ($record) => $record->isTransferOverdue() ? 'danger' : 'secondary'),
                    ]),
                ]),

            Section::make(__('Estimation & Transfer'))
                ->icon('heroicon-o-calculator')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('estimated_value')
                            ->label(__('Estimated Value'))
                            ->money('ETB')
                            ->placeholder(__('Not estimated')),
                        TextEntry::make('estimation_date')
                            ->label(__('Estimation Date'))
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('transferred_date')
                            ->label(__('Transfer Date'))
                            ->date()
                            ->placeholder(__('Not transferred')),
                        TextEntry::make('transferredToSubCity.name_am')
                            ->label(__('Transferred To'))
                            ->placeholder('-'),
                    ]),
                ]),

            Section::make(__('Sale / Revenue'))
                ->icon('heroicon-o-banknotes')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('sold_amount')
                            ->label(__('Sold Amount'))
                            ->money('ETB')
                            ->placeholder(__('Not sold')),
                        TextEntry::make('sold_date')
                            ->label(__('Sold Date'))
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('authority_share')
                            ->label(__('Authority Share (60%)'))
                            ->money('ETB')
                            ->placeholder('-'),
                        TextEntry::make('city_finance_share')
                            ->label(__('City Finance (40%)'))
                            ->money('ETB')
                            ->placeholder('-'),
                    ]),
                ])
                ->visible(fn ($record) => $record->status === 'sold'),

            Section::make(__('Disposal'))
                ->icon('heroicon-o-trash')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('disposed_date')
                            ->label(__('Disposed Date'))
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('disposal_reason')
                            ->label(__('Disposal Reason'))
                            ->placeholder('-'),
                    ]),
                ])
                ->visible(fn ($record) => $record->status === 'disposed'),

            Section::make(__('Notes'))
                ->schema([
                    TextEntry::make('notes')
                        ->label(__('Notes'))
                        ->placeholder('-')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    // ──────────────────────────────────────────────────
    //  TABLE — Central Asset Inventory
    // ──────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label(__('Asset ID'))
                    ->prefix('AST-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label(__('Description'))
                    ->searchable()
                    ->wrap()
                    ->limit(40),
                Tables\Columns\TextColumn::make('quantity')
                    ->label(__('Qty'))
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('unit')
                    ->label(__('Unit'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_perishable')
                    ->label(__('Perish.'))
                    ->boolean()
                    ->trueIcon('heroicon-o-clock')
                    ->trueColor('danger')
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('secondary')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('estimated_value')
                    ->label(__('Est. Value'))
                    ->money('ETB')
                    ->sortable(),
                Tables\Columns\TextColumn::make('seized_date')
                    ->label(__('Seized'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('seizure_receipt_number')
                    ->label(__('Receipt #'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('seizedByUser.name')
                    ->label(__('Officer'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('violationRecord.violator.full_name_am')
                    ->label(__('Violator'))
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('transfer_deadline')
                    ->label(__('Deadline'))
                    ->date()
                    ->color(fn ($record) => $record->isTransferOverdue() ? 'danger' : null)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'seized'      => __('Seized'),
                        'handed_over' => __('Handed Over'),
                        'estimated'   => __('Estimated'),
                        'transferred' => __('Transferred'),
                        'sold'        => __('Sold'),
                        'disposed'    => __('Disposed'),
                        default       => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'seized'      => 'danger',
                        'handed_over' => 'warning',
                        'estimated'   => 'info',
                        'transferred' => 'info',
                        'sold'        => 'success',
                        'disposed'    => 'secondary',
                        default       => 'secondary',
                    }),
                Tables\Columns\TextColumn::make('sold_amount')
                    ->label(__('Sold'))
                    ->money('ETB')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('seized_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'seized'      => __('Seized'),
                        'handed_over' => __('Handed Over'),
                        'estimated'   => __('Estimated'),
                        'transferred' => __('Transferred'),
                        'sold'        => __('Sold'),
                        'disposed'    => __('Disposed'),
                    ]),
                Tables\Filters\TernaryFilter::make('is_perishable')
                    ->label(__('Perishable'))
                    ->boolean()
                    ->trueLabel(__('Perishable Only'))
                    ->falseLabel(__('Non-Perishable Only')),
                Tables\Filters\Filter::make('overdue_transfer')
                    ->label(__('Overdue Transfer'))
                    ->query(fn (Builder $query) => $query
                        ->whereNotNull('transfer_deadline')
                        ->whereNull('transferred_date')
                        ->where('transfer_deadline', '<', now()->toDateString())
                    )
                    ->toggle(),
                Tables\Filters\SelectFilter::make('seized_by')
                    ->label(__('Seized By'))
                    ->relationship('seizedByUser', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->headerActions([
                Actions\ExportAction::make()
                    ->exporter(ConfiscatedAssetExporter::class)
                    ->formats([ExportFormat::Csv]),
            ])

            // ── Row-level Lifecycle Quick Actions ──────────
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make()
                    ->visible(fn () => static::canManage()),

                // Activity 2: Handover
                Actions\Action::make('hand_over')
                    ->label(__('Hand Over'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('warning')
                    ->visible(fn (ConfiscatedAsset $record) => $record->status === 'seized' && static::canManage())
                    ->form([
                        Forms\Components\Select::make('received_by')
                            ->label(__('Received By (Asset Manager / Storekeeper)'))
                            ->options(fn () => cache()->remember('users_options_simple', 300, fn () => User::pluck('name', 'id')))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (ConfiscatedAsset $record, array $data): void {
                        $record->markHandedOver($data['received_by']);
                        Notification::make()->title(__('Asset handed over successfully'))->success()->send();
                    }),

                // Activity 3: Estimate
                Actions\Action::make('estimate')
                    ->label(__('Estimate'))
                    ->icon('heroicon-o-calculator')
                    ->color('info')
                    ->visible(fn (ConfiscatedAsset $record) => in_array($record->status, ['handed_over']) && static::canManage())
                    ->form([
                        Forms\Components\TextInput::make('estimated_value')
                            ->label(__('Estimated Market Value (Birr)'))
                            ->numeric()
                            ->prefix('ETB')
                            ->minValue(0)
                            ->required(),
                    ])
                    ->action(function (ConfiscatedAsset $record, array $data): void {
                        $record->recordEstimation((float) $data['estimated_value']);
                        Notification::make()->title(__('Asset estimated at ETB ' . number_format($data['estimated_value'], 2)))->success()->send();
                    }),

                // Activity 4: Transfer
                Actions\Action::make('transfer')
                    ->label(__('Transfer'))
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->visible(fn (ConfiscatedAsset $record) => in_array($record->status, ['estimated']) && static::canManage())
                    ->form([
                        Forms\Components\Select::make('sub_city_id')
                            ->label(__('Transfer to Sub City Depot'))
                            ->options(fn () => cache()->remember('subcities_options_simple', 3600, fn () => SubCity::pluck('name_am', 'id')))
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (ConfiscatedAsset $record, array $data): void {
                        $record->markTransferred($data['sub_city_id']);
                        Notification::make()->title(__('Asset transferred to sub-city depot'))->success()->send();
                    }),

                // Activity 5: Sell
                Actions\Action::make('sell')
                    ->label(__('Record Sale'))
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (ConfiscatedAsset $record) => in_array($record->status, ['transferred']) && static::canManage())
                    ->form([
                        Forms\Components\TextInput::make('sold_amount')
                            ->label(__('Sale Price (Birr)'))
                            ->numeric()
                            ->prefix('ETB')
                            ->minValue(0.01)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, $state) {
                                if ($state) {
                                    $set('authority_share_preview', 'ETB ' . number_format((float) $state * 0.60, 2));
                                    $set('city_finance_preview', 'ETB ' . number_format((float) $state * 0.40, 2));
                                }
                            }),
                        Forms\Components\Placeholder::make('authority_share_preview')
                            ->label(__('Authority Share (60%)'))
                            ->content('-'),
                        Forms\Components\Placeholder::make('city_finance_preview')
                            ->label(__('City Finance Share (40%)'))
                            ->content('-'),
                    ])
                    ->action(function (ConfiscatedAsset $record, array $data): void {
                        $record->recordSale((float) $data['sold_amount']);
                        Notification::make()
                            ->title(__('Sale recorded: ETB ' . number_format($data['sold_amount'], 2)))
                            ->body(__('Authority: ETB ' . number_format($data['sold_amount'] * 0.60, 2) . ' | City: ETB ' . number_format($data['sold_amount'] * 0.40, 2)))
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading(__('Record Asset Sale'))
                    ->modalDescription(__('This action is irreversible. The 60/40 revenue split will be calculated automatically per Regulation 150/2023 Article 28.')),

                // Activity 6: Dispose
                Actions\Action::make('dispose')
                    ->label(__('Dispose'))
                    ->icon('heroicon-o-trash')
                    ->color('gray')
                    ->visible(fn (ConfiscatedAsset $record) => in_array($record->status, ['estimated', 'transferred']) && static::canManage())
                    ->form([
                        Forms\Components\TextInput::make('disposal_reason')
                            ->label(__('Disposal Reason / Method'))
                            ->helperText(__('e.g. Destruction by committee, recycled, contaminated, etc.'))
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(function (ConfiscatedAsset $record, array $data): void {
                        $record->recordDisposal($data['disposal_reason']);
                        Notification::make()->title(__('Asset marked as disposed'))->success()->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading(__('Dispose Asset'))
                    ->modalDescription(__('This will permanently mark this asset as disposed. This action cannot be undone.')),
            ])

            // ── Bulk Actions ──────────
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()?->hasAnyRole(['admin', 'super_admin'])),
                ]),
                Actions\ExportBulkAction::make()
                    ->exporter(ConfiscatedAssetExporter::class)
                    ->formats([ExportFormat::Csv]),
            ]);
    }

    // ──────────────────────────────────────────────────
    //  PAGES
    // ──────────────────────────────────────────────────

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListConfiscatedAssets::route('/'),
            'create' => Pages\CreateConfiscatedAsset::route('/create'),
            'view'   => Pages\ViewConfiscatedAsset::route('/{record}'),
            'edit'   => Pages\EditConfiscatedAsset::route('/{record}/edit'),
        ];
    }

    // ──────────────────────────────────────────────────
    //  ACCESS CONTROL
    // ──────────────────────────────────────────────────

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('manage_confiscated_assets')
            || $user->can('seize_assets')
            || $user->can('manage_penalty_action')
            || $user->can('view_violation_records')
        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('seize_assets')
            || $user->can('manage_confiscated_assets')
            || $user->can('manage_penalty_action')
        );
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();
        if (! $user) return false;

        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_confiscated_assets') || $user->can('manage_penalty_action')) {
            return true;
        }

        // Officers can edit their own seizures
        if ($user->can('seize_assets') && $record->seized_by === $user->id) {
            return true;
        }

        return false;
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();
        return (bool) $user && $user->hasAnyRole(['admin', 'super_admin']);
    }

    /**
     * Check if current user can perform lifecycle management actions.
     */
    protected static function canManage(): bool
    {
        $user = auth()->user();
        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('manage_confiscated_assets')
            || $user->can('manage_penalty_action')
        );
    }

    // ──────────────────────────────────────────────────
    //  JURISDICTION-SCOPED QUERY
    // ──────────────────────────────────────────────────

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->with([
            'violationRecord',
            'violationRecord.violator',
            'violationRecord.violationType',
            'seizedByUser',
            'receivedByUser',
            'transferredToSubCity',
        ]);

        if (! $user) {
            return $query;
        }

        // Admins see everything
        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action')) {
            return $query;
        }

        // Supervisors see their sub-city
        if ($user->hasRole('supervisor')) {
            $subCityId = JurisdictionHelper::getSubCityId($user);
            return $query->when($subCityId, function (Builder $q) use ($subCityId) {
                $q->whereHas('violationRecord', fn (Builder $vr) => $vr->where('sub_city_id', $subCityId));
            });
        }

        // Officers see only their own seizures
        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
            return $query->where('seized_by', $user->id);
        }

        return $query;
    }
}
