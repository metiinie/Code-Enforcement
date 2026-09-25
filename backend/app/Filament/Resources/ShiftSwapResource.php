<?php

namespace App\Filament\Resources;

use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Support\EthiopianDate;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ShiftSwapResource extends Resource
{
    protected static ?string $model = ShiftSwap::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Shift Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Shift Swap');
    }

    public static function getModelLabel(): string
    {
        return __('Shift Swap');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Shift Swaps');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        $query = parent::getEloquentQuery();

        if (! $user) {
            return $query;
        }

        if ($user->hasAnyRole(['admin', 'super_admin'])) {
            return $query;
        }

        if ($user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            if (! $subCityId && ! $woredaId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('employeeFrom', function (Builder $employeeQuery) use ($subCityId, $woredaId) {
                if ($woredaId) {
                    $employeeQuery->where('woreda_id', $woredaId);
                } elseif ($subCityId) {
                    $employeeQuery->where('sub_city_id', $subCityId);
                }
            })->orWhereHas('employeeTo', function (Builder $employeeQuery) use ($subCityId, $woredaId) {
                if ($woredaId) {
                    $employeeQuery->where('woreda_id', $woredaId);
                } elseif ($subCityId) {
                    $employeeQuery->where('sub_city_id', $subCityId);
                }
            });
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        $user = Auth::user();
        $employeeQuery = Employee::query()->active()->orderBy('first_name_am');

        if ($user && $user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            if ($woredaId) {
                $employeeQuery->where('woreda_id', $woredaId);
            } elseif ($subCityId) {
                $employeeQuery->where('sub_city_id', $subCityId);
            } else {
                $employeeQuery->whereRaw('1 = 0');
            }

            $guard = (string) config('auth.defaults.guard', 'web');
            ShiftAssignmentResource::applySupervisorRosterStaffFilter($employeeQuery, $guard);

            $geo = ShiftAssignmentResource::resolveSupervisorGeography($user);
            if ($geo && $geo['exclude_employee_id']) {
                $employeeQuery->where('employees.id', '!=', $geo['exclude_employee_id']);
            }
        }

        $employeeOptions = $employeeQuery->get()
            ->mapWithKeys(fn ($e) => [$e->id => $e->employee_id.' – '.$e->full_name_am])
            ->all();

        return $schema->schema([
            Section::make(__('Swap Request'))
                ->schema([
                    Forms\Components\Select::make('employee_from')
                        ->label(__('Employee (Giving Shift)'))
                        ->options($employeeOptions)
                        ->searchable()
                        ->required()
                        ->live(),
                    Forms\Components\Select::make('employee_to')
                        ->label(__('Employee (Taking Shift)'))
                        ->options($employeeOptions)
                        ->searchable()
                        ->required()
                        ->rules([
                            fn (Get $get): \Closure => function (string $attr, $value, \Closure $fail) use ($get): void {
                                if ($value && $get('employee_from') == $value) {
                                    $fail(__('The receiving employee must be different from the one giving the shift.'));
                                }
                            },
                        ])
                        ->helperText(function (Get $get): ?string {
                            $empTo = $get('employee_to');
                            if (! $empTo) {
                                return null;
                            }
                            $today = EthiopianDate::todayGregorianInAddisAbaba();
                            $hasActive = ShiftAssignment::query()
                                ->where('employee_id', $empTo)
                                ->where('status', 'scheduled')
                                ->whereDate('end_date', '>=', $today)
                                ->exists();

                            return $hasActive
                                ? __('Receiving officer has an active shift: both officers will mutually exchange their shift assignments.')
                                : __('Receiving officer is unassigned: shift will be transferred directly.');
                        })
                        ->live(),
                    Forms\Components\Select::make('shift_assignment_id')
                        ->label(__('Shift Assignment'))
                        ->options(function (Get $get) {
                            $empFrom = $get('employee_from');
                            if (! $empFrom) {
                                return [];
                            }
                            $today = EthiopianDate::todayGregorianInAddisAbaba();

                            return ShiftAssignment::query()
                                ->where('employee_id', $empFrom)
                                ->where('status', 'scheduled')
                                ->whereDate('end_date', '>=', $today)
                                ->with('shift')
                                ->orderBy('assigned_date', 'asc')
                                ->get()
                                ->mapWithKeys(fn ($a) => [$a->id => (EthiopianDate::toEcYmdAmharic($a->assigned_date) ?? EthiopianDate::toEcYmd($a->assigned_date) ?? $a->assigned_date->format('Y-m-d')).' – '.($a->shift?->name ?? '').' (Block '.$a->block.')'])
                                ->all();
                        })
                        ->required()
                        ->live(),
                    Forms\Components\Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'approved' => __('Approved (Execute swap immediately)'),
                            'pending' => __('Pending (Draft / Needs approval)'),
                            'rejected' => __('Rejected'),
                        ])
                        ->default('approved')
                        ->required(),
                    Forms\Components\Select::make('approved_by')
                        ->label(__('Approved By'))
                        ->relationship('approvedBy', 'name')
                        ->searchable()
                        ->visible(fn (Get $get) => in_array($get('status'), ['approved', 'rejected'])),
                    Forms\Components\Textarea::make('reason')->label(__('Reason'))->maxLength(1000)->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employeeFrom.employee_id')->label(__('From (ID)'))->sortable(),
                Tables\Columns\TextColumn::make('employeeFrom.full_name_am')->label(__('From')),
                Tables\Columns\TextColumn::make('employeeTo.employee_id')->label(__('To (ID)'))->sortable(),
                Tables\Columns\TextColumn::make('employeeTo.full_name_am')->label(__('To')),
                Tables\Columns\TextColumn::make('shiftAssignment.assigned_date')
                    ->label(__('Shift date (Ethiopian)'))
                    ->formatStateUsing(fn ($state) => EthiopianDate::toEcYmdAmharic($state) ?? '-'),
                Tables\Columns\TextColumn::make('shiftAssignment.shift.name')->label(__('Shift')),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->label(__('Status'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => __('Pending'),
                        'approved' => __('Approved'),
                        'rejected' => __('Rejected'),
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('approvedBy.name')->label(__('Approved By'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(function ($query) {
                /** @var \App\Models\User|null $user */
                $user = Auth::user();
                if ($user && ! $user->can('approve_shift_swap')) {
                    $employee = Employee::query()->where('user_id', $user->id)->first();
                    if ($employee) {
                        $query->where(function ($q) use ($employee) {
                            $q->where('employee_from', $employee->id)
                                ->orWhere('employee_to', $employee->id);
                        });
                    }
                }

                return $query;
            })
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('Status'))->options([
                    'pending' => __('Pending'),
                    'approved' => __('Approved'),
                    'rejected' => __('Rejected'),
                ]),
            ])
            ->actions([
                Action::make('approve')
                    ->label(__('Approve'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ShiftSwap $record): bool => $record->status === 'pending' && (bool) (Auth::user()?->hasAnyRole(['admin', 'super_admin', 'supervisor']) || Auth::user()?->can('approve_shift_swap')))
                    ->action(function (ShiftSwap $record): void {
                        $record->update([
                            'status' => 'approved',
                            'approved_by' => Auth::id(),
                        ]);

                        Notification::make()
                            ->title(__('Shift swap approved successfully.'))
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label(__('Reject'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (ShiftSwap $record): bool => $record->status === 'pending' && (bool) (Auth::user()?->hasAnyRole(['admin', 'super_admin', 'supervisor']) || Auth::user()?->can('approve_shift_swap')))
                    ->action(function (ShiftSwap $record): void {
                        $record->update([
                            'status' => 'rejected',
                            'approved_by' => Auth::id(),
                        ]);

                        Notification::make()
                            ->title(__('Shift swap rejected.'))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\ShiftSwapResource\Pages\ListShiftSwaps::route('/'),
            'create' => \App\Filament\Resources\ShiftSwapResource\Pages\CreateShiftSwap::route('/create'),
            'edit' => \App\Filament\Resources\ShiftSwapResource\Pages\EditShiftSwap::route('/{record}/edit'),
        ];
    }

    /** Shift Swap is hidden from officers; only supervisors/admins see and manage it. */
    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('approve_shift_swap'));
    }

    /** Only supervisors/admins create and approve swaps; officers can only view. */
    public static function canCreate(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('approve_shift_swap'));
    }

    /** Only supervisors/admins can approve or reject. */
    public static function canEdit($record): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('approve_shift_swap'));
    }

    public static function canDelete($record): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('approve_shift_swap'));
    }
}
