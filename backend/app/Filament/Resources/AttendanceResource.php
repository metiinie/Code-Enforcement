<?php

namespace App\Filament\Resources;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Support\EthiopianDate;
use App\Support\EthiopianTime;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('Shift Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Attendance');
    }

    public static function getModelLabel(): string
    {
        return __('Attendance');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Attendance');
    }

    protected static function googleMapsUrlFromLocation(?string $location): ?string
    {
        if (! $location) {
            return null;
        }

        if (preg_match('/Google Maps:\s*(https:\/\/www\.google\.com\/maps\?q=[^|\s]+)/', $location, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        $query = parent::getEloquentQuery();

        if (! $user) {
            return $query;
        }

        // Officers should only ever see their own attendance.
        if ($user->hasAnyRole(['field_officer', 'officer', 'enforcement_officer'])) {
            $employee = Employee::query()->where('user_id', $user->id)->first();

            return $employee
                ? $query->where('employee_id', $employee->id)
                : $query->whereRaw('1 = 0');
        }

        // Supervisors: officers in the same woreda (or sub_city if woreda not set).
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
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $employee = $user instanceof User
            ? Employee::query()->where('user_id', $user->id)->first()
            : null;
        $defaultEmployeeId = $employee?->id;

        return $schema->schema([
            Section::make(__('Attendance'))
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
                                // Officers can only select themselves.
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
                        ->default($defaultEmployeeId)
                        ->required()
                        ->live()
                        ->disabled(function () use ($defaultEmployeeId): bool {
                            /** @var \App\Models\User|null $user */
                            $user = Auth::user();

                            return (bool) ($user?->hasAnyRole(['field_officer', 'enforcement_officer', 'officer']) && $defaultEmployeeId);
                        }),
                    Forms\Components\Select::make('shift_assignment_id')
                        ->label(__('Shift Assignment'))
                        ->options(fn (Get $get) => ShiftAssignment::query()
                            ->when($get('employee_id'), fn ($q, $v) => $q->where('employee_id', $v))
                            ->whereIn('status', ['scheduled', 'completed'])
                            ->orderBy('assigned_date', 'desc')
                            ->get()
                            ->mapWithKeys(fn ($a) => [$a->id => (EthiopianDate::toEcYmdAmharic($a->assigned_date) ?? EthiopianDate::toEcYmd($a->assigned_date) ?? $a->assigned_date->format('Y-m-d')).' – '.$a->shift?->name.' (Block '.$a->block.')'])
                            ->all())
                        ->searchable()
                        ->required()
                        ->disabled(function () use ($defaultEmployeeId): bool {
                            /** @var \App\Models\User|null $user */
                            $user = Auth::user();

                            return (bool) ($user?->hasAnyRole(['field_officer', 'enforcement_officer', 'officer']) && $defaultEmployeeId);
                        }),
                    Forms\Components\DateTimePicker::make('check_in')
                        ->label(__('Check in (Ethiopian calendar)'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->seconds(false)
                        ->default(now('Africa/Addis_Ababa'))
                        ->disabled()
                        ->dehydrated(false),
                    Forms\Components\DateTimePicker::make('check_out')
                        ->label(__('Check out (Ethiopian calendar)'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->seconds(false),
                    Forms\Components\Textarea::make('remarks')
                        ->label(__('Reasons / Remarks'))
                        ->maxLength(1000)
                        ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('attendance_date')
                    ->label(__('Attendance date (Ethiopian)'))
                    ->formatStateUsing(fn ($state) => EthiopianDate::toEcYmdAmharic($state) ?? '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('shiftAssignment.shift.name')->label(__('Shift')),
                Tables\Columns\TextColumn::make('shiftAssignment.block')->label(__('Block / Zone'))->placeholder('---')->toggleable(),
                Tables\Columns\TextColumn::make('check_in')
                    ->label(__('Check in (Ethiopian date & time)'))
                    ->formatStateUsing(fn ($state) => $state ? (EthiopianDate::toEcAmharicDateAndTime($state) ?? '-') : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_in_location')
                    ->label(__('Check-in Location'))
                    ->searchable()
                    ->copyable()
                    ->url(fn (Attendance $record): ?string => static::googleMapsUrlFromLocation($record->check_in_location))
                    ->openUrlInNewTab()
                    ->limit(45)
                    ->wrap()
                    ->placeholder('---'),
                Tables\Columns\TextColumn::make('check_out')
                    ->label(__('Check out (Ethiopian date & time)'))
                    ->formatStateUsing(fn ($state) => $state ? (EthiopianDate::toEcAmharicDateAndTime($state) ?? '-') : '-')
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_out_location')
                    ->label(__('Check-out Location'))
                    ->searchable()
                    ->copyable()
                    ->url(fn (Attendance $record): ?string => static::googleMapsUrlFromLocation($record->check_out_location))
                    ->openUrlInNewTab()
                    ->limit(45)
                    ->wrap()
                    ->placeholder('---'),
                Tables\Columns\TextColumn::make('attendance_status')->badge()
                    ->label(__('Attendance Status'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'present' => __('Present'),
                        'absent' => __('Absent'),
                        'late' => __('Late'),
                        'pending' => __('Pending'),
                        'half_day' => __('Half Day'),
                        'overtime' => __('Overtime'),
                        'on_leave' => __('On Leave'),
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'present' => 'success',
                        'absent' => 'danger',
                        'late' => 'warning',
                        'pending' => 'gray',
                        'half_day' => 'info',
                        'on_leave' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('remarks')
                    ->label(__('Reasons / Remarks'))
                    ->limit(200)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->defaultSort('attendance_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('attendance_status')
                    ->label(__('Attendance Status'))
                    ->options([
                        'pending' => __('Pending'),
                        'present' => __('Present'),
                        'absent' => __('Absent'),
                        'late' => __('Late'),
                        'half_day' => __('Half Day'),
                        'on_leave' => __('On Leave'),
                    ]),
                Tables\Filters\Filter::make('more_absent_than_present')
                    ->label(__('More Absent than Present'))
                    ->query(function (Builder $query): Builder {
                        return $query->whereRaw("
                            (
                                SELECT COUNT(*)
                                FROM attendances a2
                                WHERE a2.employee_id = attendances.employee_id
                                  AND a2.attendance_status = 'absent'
                            ) >
                            (
                                SELECT COUNT(*)
                                FROM attendances a3
                                WHERE a3.employee_id = attendances.employee_id
                                  AND a3.attendance_status IN ('present','late','half_day','overtime')
                            )
                        ");
                    }),
                Tables\Filters\Filter::make('more_present_than_absent')
                    ->label(__('More Present than Absent'))
                    ->query(function (Builder $query): Builder {
                        return $query->whereRaw("
                            (
                                SELECT COUNT(*)
                                FROM attendances a2
                                WHERE a2.employee_id = attendances.employee_id
                                  AND a2.attendance_status IN ('present','late','half_day','overtime')
                            ) >
                            (
                                SELECT COUNT(*)
                                FROM attendances a3
                                WHERE a3.employee_id = attendances.employee_id
                                  AND a3.attendance_status = 'absent'
                            )
                        ");
                    }),
            ])
            ->modifyQueryUsing(function ($query) {
                /** @var \App\Models\User|null $user */
                $user = Auth::user();
                if ($user && $user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
                    $employee = Employee::query()->where('user_id', $user->id)->first();
                    if ($employee) {
                        // All daily rows for this officer (history while assignment is active or completed).
                        $query->where('employee_id', $employee->id)
                            ->whereHas('shiftAssignment', function (Builder $shiftAssignmentQuery) {
                                $shiftAssignmentQuery->whereIn('status', ['scheduled', 'completed']);
                            });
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
            ->actions([
                Action::make('check_in')
                    ->label(__('Check in'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(function (Attendance $record): bool {
                        /** @var \App\Models\User|null $user */
                        $user = Auth::user();
                        if (! $user || ! ($user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'field_officer', 'enforcement_officer', 'officer']) || $user->can('manage_attendance'))) {
                            return false;
                        }

                        $assignment = $record->shiftAssignment;
                        $shift = $assignment?->shift;
                        if (! $assignment || ! $shift) {
                            return false;
                        }

                        if ($record->check_in) {
                            return false;
                        }

                        if (($assignment->status ?? null) !== 'scheduled') {
                            return false;
                        }

                        // Past today’s shift window end (repeats each day for the 30-day assignment).
                        $today = Carbon::parse(EthiopianDate::todayGregorianInAddisAbaba())->startOfDay();
                        $todayStr = $today->format('Y-m-d');
                        $assignedStartStr = Carbon::parse($assignment->assigned_date)->format('Y-m-d');
                        $assignedEndStr = Carbon::parse($assignment->end_date)->format('Y-m-d');
                        if ($todayStr < $assignedStartStr || $todayStr > $assignedEndStr) {
                            return false;
                        }

                        [, $end] = EthiopianTime::shiftWindowOnLocalDate($shift, $today);

                        return ! now('Africa/Addis_Ababa')->greaterThan($end);
                    })
                    ->disabled(function (Attendance $record): bool {
                        $assignment = $record->shiftAssignment;
                        if (! $assignment) {
                            return true;
                        }

                        // Disabled until shift becomes active.
                        return ! $assignment->isWithinShift();
                    })
                    ->action(function (Attendance $record): void {
                        $assignment = $record->shiftAssignment;

                        if (! $assignment || ! $assignment->isWithinShift()) {
                            Notification::make()
                                ->title(__('Check-in is available only during the active shift window.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($record->check_in) {
                            Notification::make()
                                ->title(__('Already checked in.'))
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->check_in = Carbon::parse(now('Africa/Addis_Ababa'));
                        $record->check_in_location = null;
                        $record->save();

                        Notification::make()
                            ->title(__('Check-in recorded successfully.'))
                            ->success()
                            ->send();
                    }),

                Action::make('check_out')
                    ->label(__('Check out & go to report'))
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('primary')
                    ->form([
                        Forms\Components\Textarea::make('lateReason')
                            ->label(__('Reason for late check-in'))
                            ->rows(3)
                            ->maxLength(2000),
                        Forms\Components\Textarea::make('earlyCheckoutReason')
                            ->label(__('Reason for early checkout'))
                            ->rows(3)
                            ->maxLength(2000),
                        Forms\Components\Textarea::make('halfDayReason')
                            ->label(__('Reason for half day'))
                            ->rows(3)
                            ->maxLength(2000),
                    ])
                    ->visible(function (Attendance $record): bool {
                        /** @var \App\Models\User|null $user */
                        $user = Auth::user();
                        if (! $user?->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
                            return false;
                        }

                        $assignment = $record->shiftAssignment;
                        if (! $assignment || ! $assignment->shift) {
                            return false;
                        }

                        if (! $record->check_in || $record->check_out) {
                            return false;
                        }

                        if (($assignment->status ?? null) !== 'scheduled') {
                            return false;
                        }

                        $today = EthiopianDate::todayGregorianInAddisAbaba();
                        $recordDay = $record->attendance_date
                            ? Carbon::parse($record->attendance_date)->toDateString()
                            : null;
                        if (! $recordDay || $recordDay !== $today) {
                            return false;
                        }

                        // Visible if checked in and not yet checked out
                        return (bool) ($record->check_in && ! $record->check_out);
                    })
                    ->action(function (Attendance $record, array $data) {
                        $assignment = $record->shiftAssignment;
                        $shift = $assignment?->shift;

                        if (! $assignment || ! $shift) {
                            return;
                        }

                        if (! $record->check_in || $record->check_out) {
                            return;
                        }

                        $now = now('Africa/Addis_Ababa');
                        $window = $assignment->shiftWindowForInstant($now);
                        if ($window) {
                            $shiftStart = $window['start'];
                            $shiftEnd = $window['end'];
                        } elseif ($shift) {
                            [$shiftStart, $shiftEnd] = EthiopianTime::shiftWindowOnLocalDate($shift, $now);
                        } else {
                            $shiftStart = $record->check_in ? Carbon::parse($record->check_in) : $now;
                            $shiftEnd = $now;
                        }

                        // Late means late check-in (beyond grace period).
                        $graceEnd = $shiftStart->copy()->addMinutes(\App\Models\Attendance::GRACE_MINUTES);
                        $isLate = $record->check_in->greaterThan($graceEnd);

                        // Early checkout check (mirrors Attendance's intent).
                        $workedHours = $now->diffInHours(Carbon::parse($record->check_in));
                        $isEarly = $now->lessThan($shiftEnd->copy()->subHours(\App\Models\Attendance::HALF_DAY_THRESHOLD_HOURS))
                            || $workedHours < \App\Models\Attendance::HALF_DAY_THRESHOLD_HOURS;

                        $isHalfDay = $record->previewAttendanceStatusAfterCheckout($now) === \App\Models\Attendance::STATUS_HALF_DAY;

                        if ($isLate && ! filled(trim((string) ($data['lateReason'] ?? '')))) {
                            Notification::make()
                                ->title(__('Late check-in reason is required.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($isEarly && ! filled(trim((string) ($data['earlyCheckoutReason'] ?? '')))) {
                            Notification::make()
                                ->title(__('Early checkout reason is required.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($isHalfDay && ! filled(trim((string) ($data['halfDayReason'] ?? '')))) {
                            Notification::make()
                                ->title(__('Half day reason is required.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $reasons = [];
                        if ($isLate) {
                            $reasons[] = 'Late check-in: '.trim((string) ($data['lateReason']));
                        }
                        if ($isEarly) {
                            $reasons[] = 'Early checkout: '.trim((string) $data['earlyCheckoutReason']);
                        }
                        if ($isHalfDay) {
                            $reasons[] = 'Half day: '.trim((string) $data['halfDayReason']);
                        }

                        $existingRemarks = trim((string) $record->remarks);
                        $record->remarks = $existingRemarks !== ''
                            ? trim($existingRemarks."\n".implode("\n", $reasons))
                            : implode("\n", $reasons);

                        $record->check_out = Carbon::parse($now);
                        $record->check_out_location = null;
                        $record->save();

                        $reportUrl = ShiftReportResource::getUrl('create').'?'.http_build_query([
                            'employee_id' => $assignment->employee_id,
                            'shift_assignment_id' => $assignment->id,
                        ]);

                        Notification::make()
                            ->title(__('Check-out recorded. Redirecting to daily report...'))
                            ->success()
                            ->send();

                        return redirect()->away($reportUrl);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\AttendanceResource\Pages\ListAttendances::route('/'),
            'create' => \App\Filament\Resources\AttendanceResource\Pages\CreateAttendance::route('/create'),
            'edit' => \App\Filament\Resources\AttendanceResource\Pages\EditAttendance::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'field_officer', 'enforcement_officer', 'officer']) || $user->can('view_attendance') || $user->can('manage_attendance'));
    }

    public static function canCreate(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_attendance'));
    }

    public static function canEdit($record): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($record instanceof Attendance && $record->status_locked) {
            return $user->can('override_attendance_lock');
        }

        return $user->hasRole('admin') || $user->can('manage_attendance');
    }

    public static function canDelete($record): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if ($record instanceof Attendance && $record->status_locked) {
            return $user->can('override_attendance_lock');
        }

        return $user->hasRole('admin') || $user->can('manage_attendance');
    }
}
