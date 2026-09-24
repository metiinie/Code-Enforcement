<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ViolationRecordResource\Pages;
use App\Filament\Resources\ViolationRecordResource\RelationManagers\ConfiscatedAssetsRelationManager;
use App\Filament\Resources\ViolationRecordResource\RelationManagers\PenaltyReceiptRelationManager;
use App\Filament\Resources\ViolationRecordResource\RelationManagers\WarningLettersRelationManager;
use App\Models\SubCity;
use App\Models\User;
use App\Models\Violator;
use App\Models\ViolationRecord;
use App\Models\ViolationType;
use App\Models\Woreda;
use App\Models\Escalation;
use Filament\Notifications\Notification;
use Filament\Forms;
use App\Models\WarningLetter;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Actions\Exports\Enums\ExportFormat;
use App\Filament\Exports\ViolationRecordExporter;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViolationRecordResource extends Resource
{
    protected static ?string $model = ViolationRecord::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Penalty & Action');
    }

    public static function getNavigationLabel(): string
    {
        return __('Violation Records');
    }

    public static function getModelLabel(): string
    {
        return __('Violation Record');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Violation Records');
    }

    public static function form(Schema $schema): Schema
    {
        $isOfficer = auth()->user()?->hasAnyRole(['field_officer', 'officer', 'enforcement_officer']) && ! auth()->user()?->hasAnyRole(['admin', 'super_admin']);

        return $schema->schema([
            Section::make(__('Action Type'))
                ->description(__('Warning path or direct penalty? The system tracks up to 3 warnings per violator — on the 3rd warning, a penalty is auto-issued.'))
                ->schema([
                    Forms\Components\Toggle::make('immediate_penalty')
                        ->label(__('Direct Penalty — No Warning Required'))
                        ->helperText(__('Check for violations requiring immediate action per spec ¶91. A penalty receipt is auto-created on save — no 3-warning count needed.'))
                        ->inline(false)
                        ->default(false)
                        ->live()
                        ->columnSpanFull()
                        ->hiddenOn('edit'),
                    Forms\Components\Placeholder::make('warning_status')
                        ->label(__('Warnings for this violator'))
                        ->content(function (Get $get) {
                            if ($get('immediate_penalty')) {
                                return __('Direct penalty selected — warning count does not apply.');
                            }

                            $violatorId = $get('violator_id');
                            if (! $violatorId) {
                                return __('Select a violator below to see their warning count.');
                            }

                            $count = WarningLetter::whereHas(
                                'violationRecord',
                                fn ($q) => $q->where('violator_id', $violatorId)
                            )->count();

                            $capped = min($count, 3);
                            $remaining = max(0, 3 - $capped);

                            if ($capped >= 3) {
                                return __('3/3 warnings reached — the next step is a penalty (auto-created).');
                            }

                            return __(':capped/3 warnings — :remaining remaining before auto-penalty.', ['capped' => $capped, 'remaining' => $remaining]);
                        })
                        ->columnSpanFull()
                        ->hiddenOn('edit'),
                ])
                ->columns(1),

            Section::make(__('Violator & Violation Type'))
                ->schema([
                    Forms\Components\Select::make('violator_id')
                        ->label(__('Violator'))
                        ->options(fn () => Violator::query()
                            ->select(['id', 'full_name_am', 'full_name_en', 'phone', 'id_number'])
                            ->latest()
                            ->limit(100)
                            ->get()
                            ->mapWithKeys(fn ($v) => [
                                $v->id => ($v->full_name_am ?: $v->full_name_en) .
                                          ($v->full_name_en && $v->full_name_am ? " ({$v->full_name_en})" : '') .
                                          ($v->phone ? " - {$v->phone}" : '') .
                                          ($v->id_number ? " [{$v->id_number}]" : '')
                            ])
                            ->toArray()
                        )
                        ->preload()
                        ->searchable()
                        ->searchDebounce(150)
                        ->searchPrompt(__('Type name, phone, or ID to search...'))
                        ->searchingMessage(__('Searching violators...'))
                        ->getSearchResultsUsing(function (string $search) {
                            return Violator::query()
                                ->select(['id', 'full_name_am', 'full_name_en', 'phone', 'id_number'])
                                ->where(function ($q) use ($search) {
                                    $q->where('full_name_am', 'like', "%{$search}%")
                                      ->orWhere('full_name_en', 'like', "%{$search}%")
                                      ->orWhere('phone', 'like', "%{$search}%")
                                      ->orWhere('id_number', 'like', "%{$search}%");
                                })
                                ->latest()
                                ->limit(30)
                                ->get()
                                ->mapWithKeys(fn ($v) => [
                                    $v->id => ($v->full_name_am ?: $v->full_name_en) .
                                              ($v->full_name_en && $v->full_name_am ? " ({$v->full_name_en})" : '') .
                                              ($v->phone ? " - {$v->phone}" : '') .
                                              ($v->id_number ? " [{$v->id_number}]" : '')
                                ])
                                ->toArray();
                        })
                        ->getOptionLabelUsing(function ($value) {
                            if (! $value) return null;
                            $v = Violator::select(['id', 'full_name_am', 'full_name_en', 'phone', 'id_number'])->find($value);
                            if (! $v) return null;
                            return ($v->full_name_am ?: $v->full_name_en) .
                                   ($v->full_name_en && $v->full_name_am ? " ({$v->full_name_en})" : '') .
                                   ($v->phone ? " - {$v->phone}" : '') .
                                   ($v->id_number ? " [{$v->id_number}]" : '');
                        })
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, $state) {
                            if ($state) {
                                $violator = Violator::find($state);
                                $count = ViolationRecord::where('violator_id', $state)->count();
                                $set('repeat_offense_count', $count);
                                if ($violator?->sub_city_id) {
                                    $set('sub_city_id', $violator->sub_city_id);
                                }
                                if ($violator?->woreda_id) {
                                    $set('woreda_id', $violator->woreda_id);
                                }
                                if ($violator?->specific_location) {
                                    $set('specific_location', $violator->specific_location);
                                }
                            }
                        })
                        ->createOptionForm([
                            Forms\Components\Select::make('type')
                                ->label(__('Type'))
                                ->options([
                                    'individual' => __('Individual'),
                                    'organization' => __('Organization'),
                                ])
                                ->default('individual')
                                ->required(),
                            Forms\Components\TextInput::make('full_name_am')
                                ->label(__('Full Name (Amharic)'))
                                ->required(),
                            Forms\Components\TextInput::make('full_name_en')
                                ->label(__('Full Name (English)')),
                            Forms\Components\TextInput::make('phone')
                                ->label(__('Phone'))
                                ->tel(),
                            Forms\Components\TextInput::make('id_number')
                                ->label(__('ID Number')),
                        ])
                        ->createOptionUsing(function (array $data): int {
                            $user = auth()->user();
                            $data['sub_city_id'] = $data['sub_city_id'] ?? \App\Helpers\JurisdictionHelper::getSubCityId($user);
                            $data['woreda_id'] = $data['woreda_id'] ?? \App\Helpers\JurisdictionHelper::getWoredaId($user);
                            return Violator::create($data)->id;
                        }),
                    Forms\Components\Select::make('violation_type_id')
                        ->label(__('Violation Type'))
                        ->options(ViolationType::active()->with('penaltySchedule')->get()->mapWithKeys(
                            fn ($v) => [$v->id => $v->display_name . ' - ETB ' . number_format($v->fine_amount, 2)]
                        ))
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, $state) {
                            if ($state) {
                                $vt = ViolationType::with('penaltySchedule')->find($state);
                                if ($vt) {
                                    $set('fine_amount', $vt->fine_amount);
                                    $set('regulation_number', $vt->regulation_reference);
                                }
                            }
                        }),
                ])
                ->columns(2),

            Section::make(__('Location & Time'))
                ->schema([
                    Forms\Components\Select::make('sub_city_id')
                        ->label(__('Sub City'))
                        ->options(fn () => SubCity::pluck('name_am', 'id'))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('woreda_id', null))
                        ->default(function () {
                            $user = auth()->user();
                            if (! $user) return null;
                            return \App\Helpers\JurisdictionHelper::getSubCityId($user)
                                ?? $user->sub_city_id
                                ?? SubCity::where('name_en', $user->sub_city)->orWhere('name_am', $user->sub_city)->value('id');
                        }),
                    Forms\Components\Select::make('woreda_id')
                        ->label(__('Woreda'))
                        ->options(function (Get $get) {
                            $subCityId = $get('sub_city_id');
                            if ($subCityId && ! is_numeric($subCityId)) {
                                $subCityId = SubCity::where('name_en', $subCityId)->orWhere('name_am', $subCityId)->value('id');
                            }
                            if (! $subCityId) {
                                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId();
                            }

                            return $subCityId
                                ? Woreda::where('sub_city_id', $subCityId)->pluck('name_am', 'id')
                                : [];
                        })
                        ->searchable()
                        ->default(function () {
                            $user = auth()->user();
                            if (! $user) return null;
                            return \App\Helpers\JurisdictionHelper::getWoredaId($user)
                                ?? $user->woreda_id
                                ?? Woreda::where(function ($q) use ($user) {
                                    $q->where('name_en', $user->woreda)->orWhere('name_am', $user->woreda);
                                })->value('id');
                        }),
                    Forms\Components\TextInput::make('block')
                        ->label(__('Block')),
                    Forms\Components\TextInput::make('specific_location')
                        ->label(__('Specific Location')),
                    Forms\Components\DatePicker::make('violation_date')
                        ->label(__('Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection()
                        ->default(now())
                        ->required(),
                    Forms\Components\TimePicker::make('violation_time')
                        ->label(__('Time'))
                        ->seconds(false),
                ])
                ->columns(3),

            Section::make(__('Penalty & Legal Reference'))
                ->schema([
                    Forms\Components\TextInput::make('fine_amount')
                        ->label(__('Potential Penalty (Birr)'))
                        ->numeric()
                        ->prefix('ETB')
                        ->minValue(0)
                        ->required()
                        ->readOnly()
                        ->hint(__('Auto-filled from violation type'))
                        ->helperText(__('Only charged when a penalty receipt is issued (after 3 warnings, or if Direct Penalty is checked). Warnings alone carry no fee.')),
                    Forms\Components\TextInput::make('repeat_offense_count')
                        ->label(__('Repeat Offense Count'))
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->readOnly($isOfficer),
                    Forms\Components\TextInput::make('regulation_number')
                        ->label(__('Regulation Number'))
                        ->readOnly(),
                    Forms\Components\TextInput::make('article')
                        ->label(__('Article'))
                        ->readOnly($isOfficer),
                    Forms\Components\TextInput::make('sub_article')
                        ->label(__('Sub Article'))
                        ->readOnly($isOfficer),
                ])
                ->columns(3),

            Section::make(__('Action & Status'))
                ->schema([
                    Forms\Components\Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'open' => __('Open'),
                            'warning_issued' => __('Warning Issued'),
                            'penalty_issued' => __('Penalty Issued'),
                            'payment_pending' => __('Payment Pending'),
                            'paid' => __('Paid'),
                            'court_filed' => __('Court Filed'),
                            'closed' => __('Closed'),
                        ])
                        ->default('open')
                        ->required()
                        ->disabled($isOfficer),
                    Forms\Components\TextInput::make('action_taken')
                        ->label(__('Action Taken')),
                    Forms\Components\Hidden::make('reported_by')
                        ->default(auth()->id()),
                    Forms\Components\Select::make('verified_by')
                        ->label(__('Verified By (Shift Leader)'))
                        ->options(fn () => User::pluck('name', 'id'))
                        ->searchable()
                        ->visible(! $isOfficer),
                    Forms\Components\Textarea::make('investigation_notes')
                        ->label(__('Investigation Notes'))
                        ->maxLength(8000)
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('Escalation Progress'))
                ->schema([
                    View::make('filament.resources.violation-record.escalation-progress'),
                ]),

            Section::make(__('Violator & Violation Type'))
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('violator.full_name_am')
                            ->label(__('Violator')),
                        TextEntry::make('violationType.name_am')
                            ->label(__('Violation Type')),
                    ]),
                ]),

            Section::make(__('Location & Time'))
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('subCity.name_am')
                            ->label(__('Sub City')),
                        TextEntry::make('woreda.name_am')
                            ->label(__('Woreda')),
                        TextEntry::make('block')
                            ->label(__('Block'))
                            ->placeholder('-'),
                        TextEntry::make('specific_location')
                            ->label(__('Specific Location'))
                            ->placeholder('-'),
                        TextEntry::make('violation_date')
                            ->label(__('Date'))
                            ->date(),
                        TextEntry::make('violation_time')
                            ->label(__('Time'))
                            ->placeholder('-'),
                    ]),
                ]),

            Section::make(__('Penalty & Legal Reference'))
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('fine_amount')
                            ->label(__('Penalty Amount'))
                            ->state(fn (ViolationRecord $record) => $record->penaltyReceipts()->exists()
                                ? number_format((float) $record->fine_amount, 2) . ' ETB'
                                : __('No penalty yet — warnings only'))
                            ->color(fn (ViolationRecord $record) => $record->penaltyReceipts()->exists() ? 'danger' : 'gray'),
                        TextEntry::make('repeat_offense_count')
                            ->label(__('Repeat Offense')),
                        TextEntry::make('regulation_number')
                            ->label(__('Regulation'))
                            ->placeholder('-'),
                        TextEntry::make('article')
                            ->label(__('Article'))
                            ->placeholder('-'),
                        TextEntry::make('sub_article')
                            ->label(__('Sub Article'))
                            ->placeholder('-'),
                    ]),
                ]),

            Section::make(__('Status & Officers'))
                ->schema([
                    Grid::make(2)->schema([
                        IconEntry::make('immediate_penalty')
                            ->label(__('Direct Penalty'))
                            ->boolean()
                            ->trueIcon('heroicon-o-bolt')
                            ->falseIcon('heroicon-o-arrow-path')
                            ->trueColor('danger')
                            ->falseColor('secondary'),
                        TextEntry::make('violator_warning_count')
                            ->label(__('Total Warnings (Violator)'))
                            ->getStateUsing(function ($record): string {
                                if (! $record->violator_id) {
                                    return '0 / 3';
                                }
                                $count = WarningLetter::whereHas(
                                    'violationRecord',
                                    fn ($q) => $q->where('violator_id', $record->violator_id)
                                )->count();
                                $suffix = $count >= 3
                                    ? (' — ' . __('⚠ Penalty threshold reached'))
                                    : '';
                                return "{$count} / 3{$suffix}";
                            })
                            ->badge()
                            ->color(function ($record): string {
                                if (! $record->violator_id) {
                                    return 'secondary';
                                }
                                $count = WarningLetter::whereHas(
                                    'violationRecord',
                                    fn ($q) => $q->where('violator_id', $record->violator_id)
                                )->count();
                                return $count >= 3 ? 'danger' : ($count >= 2 ? 'warning' : 'success');
                            }),
                        TextEntry::make('status')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'open' => __('Open'),
                                'warning_issued' => __('Warning Issued'),
                                'penalty_issued' => __('Penalty Issued'),
                                'payment_pending' => __('Payment Pending'),
                                'paid' => __('Paid'),
                                'court_filed' => __('Court Filed'),
                                'closed' => __('Closed'),
                                default => $state,
                            })
                            ->color(fn (string $state): string => match ($state) {
                                'open' => 'secondary',
                                'warning_issued' => 'warning',
                                'penalty_issued' => 'info',
                                'payment_pending' => 'warning',
                                'paid' => 'success',
                                'court_filed' => 'danger',
                                'closed' => 'success',
                                default => 'secondary',
                            }),
                        TextEntry::make('action_taken')
                            ->label(__('Action Taken'))
                            ->placeholder('-'),
                        TextEntry::make('reportedByUser.name')
                            ->label(__('Reported By')),
                        TextEntry::make('verifiedByUser.name')
                            ->label(__('Verified By'))
                            ->placeholder(__('Not verified yet')),
                        TextEntry::make('investigation_notes')
                            ->label(__('Investigation Notes'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('violator.full_name_am')
                    ->label(__('Violator'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('violationType.name_am')
                    ->label(__('Violation Type'))
                    ->searchable()
                    ->wrap()
                    ->limit(40),
                Tables\Columns\TextColumn::make('violation_date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fine_amount')
                    ->label(__('Fine'))
                    ->money('ETB')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subCity.name_am')
                    ->label(__('Sub City'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('block')
                    ->label(__('Block'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('repeat_offense_count')
                    ->label(__('Repeat'))
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => __('Open'),
                        'warning_issued' => __('Warning Issued'),
                        'penalty_issued' => __('Penalty Issued'),
                        'payment_pending' => __('Payment Pending'),
                        'paid' => __('Paid'),
                        'court_filed' => __('Court Filed'),
                        'closed' => __('Closed'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'secondary',
                        'warning_issued' => 'warning',
                        'penalty_issued' => 'info',
                        'payment_pending' => 'warning',
                        'paid' => 'success',
                        'court_filed' => 'danger',
                        'closed' => 'success',
                        default => 'secondary',
                    }),
                Tables\Columns\TextColumn::make('reportedByUser.name')
                    ->label(__('Officer'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('violation_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'open' => __('Open'),
                        'warning_issued' => __('Warning Issued'),
                        'penalty_issued' => __('Penalty Issued'),
                        'payment_pending' => __('Payment Pending'),
                        'paid' => __('Paid'),
                        'court_filed' => __('Court Filed'),
                        'closed' => __('Closed'),
                    ]),
                Tables\Filters\SelectFilter::make('sub_city_id')
                    ->label(__('Sub City'))
                    ->options(fn () => SubCity::pluck('name_am', 'id')),
                Tables\Filters\SelectFilter::make('violation_type_id')
                    ->label(__('Violation Type'))
                    ->options(fn () => ViolationType::pluck('name_am', 'id'))
                    ->searchable(),
            ])
            ->headerActions([
                Actions\ExportAction::make()
                    ->exporter(ViolationRecordExporter::class)
                    ->formats([ExportFormat::Csv]),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),

                Actions\Action::make('escalate_to_court')
                    ->label(__('Escalate to Court'))
                    ->icon('heroicon-o-scale')
                    ->color('danger')
                    ->visible(fn (ViolationRecord $record) => $record->status !== 'closed' && $record->status !== 'court_filed' && (auth()->user()?->can('escalate_to_court') || auth()->user()?->hasAnyRole(['admin', 'super_admin'])))
                    ->form([
                        Forms\Components\TextInput::make('court_case_number')
                            ->label(__('Court Docket / Case Number'))
                            ->placeholder('e.g. AA-CR-2026-0012')
                            ->required(),
                        Forms\Components\DatePicker::make('hearing_date')
                            ->label(__('Scheduled Hearing Date'))
                            ->ethiopic()
                            ->closeOnDateSelection(),
                        Forms\Components\Textarea::make('reason')
                            ->label(__('Reason for Court Escalation'))
                            ->default(__('Defiance of compliance deadlines and non-settlement of administrative penalties.'))
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Legal Notes & Evidence Summary')),
                    ])
                    ->action(function (ViolationRecord $record, array $data) {
                        Escalation::create([
                            'escalatable_type'  => ViolationRecord::class,
                            'escalatable_id'    => $record->id,
                            'escalation_type'   => Escalation::TYPE_COURT,
                            'court_case_number' => $data['court_case_number'],
                            'hearing_date'      => $data['hearing_date'] ?? null,
                            'reason'            => $data['reason'],
                            'notes'             => $data['notes'] ?? null,
                            'escalated_by'      => auth()->id(),
                            'status'            => 'open',
                        ]);

                        Notification::make()
                            ->title(__('Case successfully escalated to Municipal Court'))
                            ->success()
                            ->send();
                    }),

                Actions\Action::make('escalate_to_task_force')
                    ->label(__('Joint Task Force'))
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('warning')
                    ->visible(fn (ViolationRecord $record) => $record->status !== 'closed' && (auth()->user()?->can('escalate_to_task_force') || auth()->user()?->hasAnyRole(['admin', 'super_admin'])))
                    ->form([
                        Forms\Components\TextInput::make('task_force_agency')
                            ->label(__('Inter-Agency Unit / Partner'))
                            ->placeholder('e.g. Federal Police, Revenue Bureau, Trade Bureau')
                            ->required(),
                        Forms\Components\Textarea::make('reason')
                            ->label(__('Justification for Task Force Intervention'))
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label(__('Coordination Plan & Details')),
                    ])
                    ->action(function (ViolationRecord $record, array $data) {
                        Escalation::create([
                            'escalatable_type'  => ViolationRecord::class,
                            'escalatable_id'    => $record->id,
                            'escalation_type'   => Escalation::TYPE_TASK_FORCE,
                            'court_case_number' => $data['task_force_agency'],
                            'reason'            => $data['reason'],
                            'notes'             => $data['notes'] ?? null,
                            'escalated_by'      => auth()->id(),
                            'status'            => 'open',
                        ]);

                        Notification::make()
                            ->title(__('Case escalated to Multi-Agency Task Force'))
                            ->warning()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Actions\DeleteBulkAction::make(),
                Actions\ExportBulkAction::make()
                    ->exporter(ViolationRecordExporter::class)
                    ->formats([ExportFormat::Csv]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PenaltyReceiptRelationManager::class, // relationship: penaltyReceipts
            WarningLettersRelationManager::class,
            ConfiscatedAssetsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListViolationRecords::route('/'),
            'create' => Pages\CreateViolationRecord::route('/create'),
            'view' => Pages\ViewViolationRecord::route('/{record}'),
            'edit' => Pages\EditViolationRecord::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('manage_penalty_action')
            || $user->can('view_violation_records')
            || $user->can('create_violation_records')
            || $user->can('view_sub_city_violations')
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
            || $user->can('manage_penalty_action')
            || $user->can('create_violation_records')
        );
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action') || $user->can('edit_violation_records')) {
            return true;
        }

        // Officers can only edit their own records
        if ($user->can('create_violation_records') && $record->reported_by === $user->id) {
            return true;
        }

        return false;
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action'));
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->with(['violator', 'violationType', 'subCity', 'woreda', 'reportedByUser']);

        if (! $user) {
            return $query;
        }

        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action')) {
            return $query;
        }

        if ($user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            return $query
                ->when($subCityId, fn (Builder $q) => $q->where('sub_city_id', $subCityId))
                ->when($woredaId, fn (Builder $q) => $q->where('woreda_id', $woredaId));
        }

        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            return $query
                ->where('reported_by', $user->id)
                ->when($subCityId, fn (Builder $q) => $q->where('sub_city_id', $subCityId))
                ->when($woredaId, fn (Builder $q) => $q->where('woreda_id', $woredaId));
        }

        return $query;
    }
}
