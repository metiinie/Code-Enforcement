<?php

namespace App\Filament\Resources;

use App\Models\DailyShiftReport;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Support\EthiopianDate;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ShiftReportResource extends Resource
{
    protected static ?string $model = DailyShiftReport::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('Shift Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Daily Reports');
    }

    public static function getModelLabel(): string
    {
        return __('Daily Report');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Daily Reports');
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        $query = parent::getEloquentQuery();

        if (! $user) {
            return $query;
        }

        // Officers should only ever see their own daily reports.
        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
            $employee = Employee::query()->where('user_id', $user->id)->first();

            return $employee
                ? $query->where('employee_id', $employee->id)
                : $query->whereRaw('1 = 0');
        }

        // Supervisors: daily reports for officers in the same woreda (or sub_city if woreda not set).
        if ($user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            if (! $subCityId && ! $woredaId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('employee', function (Builder $employeeQuery) use ($user, $subCityId, $woredaId) {
                if ($woredaId) {
                    $employeeQuery->where('woreda_id', $woredaId);
                } elseif ($subCityId) {
                    $employeeQuery->where('sub_city_id', $subCityId);
                }

                $employeeQuery->where(fn ($q) => $q->whereNull('employees.user_id')->orWhere('employees.user_id', '!=', $user->id));

                $guard = (string) config('auth.defaults.guard', 'web');
                ShiftAssignmentResource::applySupervisorRosterStaffFilter($employeeQuery, $guard);
            });
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('Daily Shift Report (የውሎ ሪፖርት)'))
                ->schema([
                    Forms\Components\Select::make('employee_id')
                        ->label(__('Employee'))
                        ->options(function () {
                            /** @var \App\Models\User|null $user */
                            $user = Auth::user();

                            $query = Employee::query()
                                ->availableForWork()
                                ->orderBy('first_name_am');

                            if ($user && $user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
                                $query->where('user_id', $user->id);
                            }

                            if ($user && $user->hasRole('supervisor')) {
                                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                                $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

                                if ($woredaId || $subCityId) {
                                    if ($woredaId) {
                                        $query->where('woreda_id', $woredaId);
                                    } elseif ($subCityId) {
                                        $query->where('sub_city_id', $subCityId);
                                    }

                                    $query->where(fn ($q) => $q->whereNull('employees.user_id')->orWhere('employees.user_id', '!=', $user->id));

                                    $guard = (string) config('auth.defaults.guard', 'web');
                                    ShiftAssignmentResource::applySupervisorRosterStaffFilter($query, $guard);
                                } else {
                                    $query->whereRaw('1 = 0');
                                }
                            }

                            return $query
                                ->get()
                                ->mapWithKeys(fn ($e) => [$e->id => $e->employee_id.' – '.$e->full_name_am])
                                ->all();
                        })
                        ->searchable()
                        ->required()
                        ->live(),
                    Forms\Components\Select::make('shift_assignment_id')
                        ->label(__('Shift Assignment'))
                        ->options(function (Get $get) {
                            $employeeId = $get('employee_id');
                            if (! $employeeId) {
                                return [];
                            }

                            return ShiftAssignment::query()
                                ->where('employee_id', $employeeId)
                                ->whereIn('status', ['scheduled', 'completed'])
                                ->with('shift')
                                ->orderBy('assigned_date', 'desc')
                                ->get()
                                ->mapWithKeys(fn ($a) => [$a->id => (EthiopianDate::toEcYmdAmharic($a->assigned_date) ?? EthiopianDate::toEcYmd($a->assigned_date) ?? $a->assigned_date->format('Y-m-d')).' – '.($a->shift?->name ?? '').' (Block '.$a->block.')'])
                                ->all();
                        })
                        ->required()
                        ->live(),
                    Forms\Components\Textarea::make('report_text')
                        ->label(__('Daily Report Summary (የውሎ ሪፖርት)'))
                        ->required()
                        ->minLength(10)
                        ->maxLength(10000)
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('incident_count')
                        ->label(__('Incident Count'))
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    Forms\Components\TextInput::make('penalty_count')
                        ->label(__('Penalty Count'))
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    Forms\Components\DateTimePicker::make('submitted_at')
                        ->label(__('Submitted at'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->default(now('Africa/Addis_Ababa'))
                        ->required()
                        ->seconds(false),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_id')->label(__('Employee ID'))->sortable()->searchable(),
                Tables\Columns\TextColumn::make('employee.full_name_am')->label(__('Employee'))->searchable(['first_name_am', 'last_name_am']),
                Tables\Columns\TextColumn::make('shiftAssignment.assigned_date')
                    ->label(__('Shift date (Ethiopian)'))
                    ->formatStateUsing(fn ($state) => EthiopianDate::toEcYmdAmharic($state) ?? '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('shiftAssignment.shift.name')->label(__('Shift')),
                Tables\Columns\TextColumn::make('shiftAssignment.specific_place')
                    ->label(__('Specific place (ልዩ ቦታ)'))
                    ->placeholder('---')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('shiftAssignment.description')
                    ->label(__('Description (ተግባር)'))
                    ->limit(50)
                    ->wrap()
                    ->placeholder('---')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('incident_count')->label(__('Incident Count'))->sortable(),
                Tables\Columns\TextColumn::make('penalty_count')->label(__('Penalty Count'))->sortable(),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label(__('Submitted (Ethiopian date & time)'))
                    ->formatStateUsing(fn ($state) => EthiopianDate::toEcAmharicDateAndTime($state) ?? '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('report_text')->label(__('Report Summary'))->limit(50)->wrap()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(5)
            ->modifyQueryUsing(function ($query) {
                /** @var \App\Models\User|null $user */
                $user = Auth::user();
                if ($user && $user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
                    $employee = Employee::query()->where('user_id', $user->id)->first();
                    if ($employee) {
                        $query->where('employee_id', $employee->id);
                    }
                }

                if ($user && $user->hasRole('supervisor')) {
                    $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                    $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

                    if (! $subCityId && ! $woredaId) {
                        $query->whereRaw('1 = 0');
                    } else {
                        $query->whereHas('employee', function (Builder $employeeQuery) use ($user, $subCityId, $woredaId) {
                            if ($woredaId) {
                                $employeeQuery->where('woreda_id', $woredaId);
                            } elseif ($subCityId) {
                                $employeeQuery->where('sub_city_id', $subCityId);
                            }

                            $employeeQuery->where(fn ($q) => $q->whereNull('employees.user_id')->orWhere('employees.user_id', '!=', $user->id));

                            $guard = (string) config('auth.defaults.guard', 'web');
                            ShiftAssignmentResource::applySupervisorRosterStaffFilter($employeeQuery, $guard);
                        });
                    }
                }

                return $query;
            })
            ->filters([
                Tables\Filters\SelectFilter::make('employee_id')
                    ->label(__('Employee'))
                    ->relationship('employee', 'first_name_am')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('shift')
                    ->label(__('Shift'))
                    ->relationship('shiftAssignment.shift', 'name'),
                Tables\Filters\Filter::make('submitted_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label(__('From Date'))->ethiopic(),
                        Forms\Components\DatePicker::make('until')->label(__('Until Date'))->ethiopic(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $query, $date): Builder => $query->whereDate('submitted_at', '>=', $date))
                            ->when($data['until'], fn (Builder $query, $date): Builder => $query->whereDate('submitted_at', '<=', $date));
                    }),
            ])
            ->actions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\ShiftReportResource\Pages\ListShiftReports::route('/'),
            'create' => \App\Filament\Resources\ShiftReportResource\Pages\CreateShiftReport::route('/create'),
            'view' => \App\Filament\Resources\ShiftReportResource\Pages\ViewShiftReport::route('/{record}'),
            'edit' => \App\Filament\Resources\ShiftReportResource\Pages\EditShiftReport::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('view_shift_reports') || $user->can('submit_shift_report'));
    }

    public static function canCreate(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('submit_shift_report'));
    }

    public static function canEdit($record): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('submit_shift_report'));
    }

    public static function canDelete($record): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('view_shift_reports'));
    }
}
