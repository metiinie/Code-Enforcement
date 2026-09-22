<?php

namespace App\Filament\Resources;

use App\Filament\Resources\IncidentReportResource\Pages;
use App\Filament\Resources\IncidentReportResource\RelationManagers\FollowUpActionsRelationManager;
use App\Filament\Resources\IncidentReportResource\RelationManagers\PenaltyAssignmentsRelationManager;
use App\Models\Employee;
use App\Models\IncidentReport;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Actions\Exports\Enums\ExportFormat;
use App\Filament\Exports\IncidentReportExporter;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IncidentReportResource extends Resource
{
    protected static ?string $model = IncidentReport::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('Penalty & Action');
    }

    public static function getNavigationLabel(): string
    {
        return __('Incident Reports');
    }

    public static function getModelLabel(): string
    {
        return __('Incident Report');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Incident Reports');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('Incident Reporting'))
                ->schema([
                    Forms\Components\Select::make('employee_id')
                        ->label(__('Employee'))
                        ->options(Employee::query()->orderBy('first_name_am')->get()->mapWithKeys(fn ($e) => [$e->id => $e->employee_id.' - '.$e->full_name_am])->all())
                        ->searchable()
                        ->required(),
                    Forms\Components\Select::make('incident_type')
                        ->label(__('Incident Type'))
                        ->options([
                            'misconduct' => __('Misconduct'),
                            'non_compliance' => __('Non-compliance'),
                            'violation' => __('Violation'),
                            'attendance' => __('Attendance'),
                            'harassment' => __('Harassment'),
                            'corruption' => __('Corruption'),
                            'other' => __('Other'),
                        ])
                        ->required()
                        ->live(),
                    Forms\Components\TextInput::make('location')
                        ->label(__('Location'))
                        ->maxLength(255),
                    Forms\Components\DatePicker::make('incident_date')
                        ->label(__('Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection()
                        ->displayFormat('Y-m-d')
                        ->default(now())
                        ->required(),
                    Forms\Components\Textarea::make('description')
                        ->label(__('Description'))
                        ->required()
                        ->maxLength(8000)
                        ->columnSpanFull(),
                    Grid::make(2)
                        ->schema([
                            Forms\Components\Select::make('status')
                                ->label(__('Status'))
                                ->options([
                                    'reported' => __('Reported'),
                                    'penalty_assigned' => __('Penalty Assigned'),
                                    'in_follow_up' => __('In Follow-up'),
                                    'closed' => __('Closed'),
                                ])
                                ->default('reported')
                                ->required(),
                            Forms\Components\Select::make('reported_by')
                                ->label(__('Reported By'))
                                ->options(\App\Models\User::pluck('name', 'id'))
                                ->searchable()
                                ->default(auth()->id()),
                        ]),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_id')
                    ->label(__('Paramilitary ID'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employee.full_name_am')
                    ->label(__('Paramilitary Name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('incident_type')
                    ->label(__('Incident Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'misconduct' => __('Misconduct'),
                        'non_compliance' => __('Non-compliance'),
                        'violation' => __('Violation'),
                        'attendance' => __('Attendance'),
                        'harassment' => __('Harassment'),
                        'corruption' => __('Corruption'),
                        'other' => __('Other'),
                        default => ucfirst(str_replace('_', ' ', $state)),
                    }),
                Tables\Columns\TextColumn::make('incident_date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'reported' => __('Reported'),
                        'penalty_assigned' => __('Penalty Assigned'),
                        'in_follow_up' => __('In Follow-up'),
                        'closed' => __('Closed'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'reported' => 'secondary',
                        'penalty_assigned' => 'warning',
                        'in_follow_up' => 'info',
                        'closed' => 'success',
                        default => 'secondary',
                    }),
                Tables\Columns\TextColumn::make('reportedBy.name')
                    ->label(__('Reported By'))
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('incident_date', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'reported' => __('Reported'),
                        'penalty_assigned' => __('Penalty Assigned'),
                        'in_follow_up' => __('In Follow-up'),
                        'closed' => __('Closed'),
                    ]),
                Tables\Filters\SelectFilter::make('incident_type')
                    ->label(__('Incident Type'))
                    ->options([
                        'misconduct' => __('Misconduct'),
                        'non_compliance' => __('Non-compliance'),
                        'violation' => __('Violation'),
                        'attendance' => __('Attendance'),
                        'harassment' => __('Harassment'),
                        'corruption' => __('Corruption'),
                        'other' => __('Other'),
                    ]),
            ])
            ->headerActions([
                Actions\ExportAction::make()
                    ->exporter(IncidentReportExporter::class)
                    ->formats([ExportFormat::Csv]),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\ExportBulkAction::make()
                    ->exporter(IncidentReportExporter::class)
                    ->formats([ExportFormat::Csv]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PenaltyAssignmentsRelationManager::class,
            FollowUpActionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIncidentReports::route('/'),
            'create' => Pages\CreateIncidentReport::route('/create'),
            'view' => Pages\ViewIncidentReport::route('/{record}'),
            'edit' => Pages\EditIncidentReport::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'field_officer', 'enforcement_officer', 'officer'])
            || $user->can('manage_penalty_action')
        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        // Officers report incidents, supervisors, admin, and super_admin can also create
        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'field_officer', 'enforcement_officer', 'officer'])
            || $user->can('manage_penalty_action')
        );
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        // Admin and penalty officers can edit any
        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action')) {
            return true;
        }

        // Supervisors can edit (they assign penalties and verify)
        if ($user->hasRole('supervisor')) {
            return true;
        }

        // Officers can only edit their own reports
        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer']) && $record->reported_by === $user->id) {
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
        $query = parent::getEloquentQuery()->with(['employee', 'reportedBy']);

        if (! $user) {
            return $query;
        }

        if ($user->hasRole('admin') || $user->can('manage_penalty_action')) {
            return $query;
        }

        if ($user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            return $query->whereHas('employee', function (Builder $q) use ($subCityId, $woredaId) {
                if ($woredaId) {
                    $q->where('woreda_id', $woredaId);
                } elseif ($subCityId) {
                    $q->where('sub_city_id', $subCityId);
                } else {
                    $q->whereRaw('1 = 0');
                }
            });
        }

        if ($user->hasAnyRole(['field_officer', 'enforcement_officer', 'officer'])) {
            return $query->where('reported_by', $user->id);
        }

        return $query;
    }
}
