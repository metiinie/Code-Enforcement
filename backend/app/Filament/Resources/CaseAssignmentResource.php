<?php

namespace App\Filament\Resources;

use App\Models\CaseAssignment;
use App\Models\Complaint;
use App\Models\Officer;
use App\Models\User;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\CaseAssignments\Pages;

class CaseAssignmentResource extends Resource
{
    protected static ?string $model = CaseAssignment::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('Case Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Case Assignments');
    }

    public static function getModelLabel(): string
    {
        return __('Case Assignment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Case Assignments');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->schema([
            \Filament\Schemas\Components\Section::make(__('Assignment Details'))
                ->schema([
                    \Filament\Forms\Components\Select::make('complaint_id')
                        ->label(__('Complaint'))
                        ->options(function () {
                            $user = auth()->user();
                            $query = Complaint::query();

                            if ($user && $user->hasRole('supervisor')) {
                                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                                if ($subCityId) {
                                    $query->where(function ($q) use ($subCityId) {
                                        $q->where('sub_city_id', $subCityId)
                                          ->orWhereNull('sub_city_id');
                                    });
                                }
                            }

                            return $query->whereIn('status', ['pending', 'assigned', 'in_progress', 'under_review'])
                                ->latest()
                                ->take(100)
                                ->get()
                                ->mapWithKeys(fn ($c) => [
                                    $c->id => sprintf('%s — %s (%s)', $c->ticket_number, $c->full_name, ucfirst(str_replace('_', ' ', $c->complaint_type ?? 'Complaint'))),
                                ]);
                        })
                        ->searchable()
                        ->live()
                        ->required(),

                    \Filament\Forms\Components\Select::make('officer_id')
                        ->label(__('Assign to Officer'))
                        ->options(function ($get) {
                            $user = auth()->user();
                            $query = Officer::with('user');

                            if ($user && $user->hasRole('supervisor')) {
                                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                                if ($subCityId) {
                                    $query->whereHas('user', fn ($q) => $q->where('sub_city_id', $subCityId));
                                }
                            }

                            $complaintId = $get('complaint_id');
                            if ($complaintId) {
                                $complaint = Complaint::find($complaintId);
                                if ($complaint) {
                                    return $query->get()
                                        ->filter(fn ($off) => $off->user && $complaint->canBeInvestigatedBy($off->user))
                                        ->pluck('user.name', 'id');
                                }
                            }

                            return $query->get()->pluck('user.name', 'id');
                        })
                        ->searchable()
                        ->required(),

                    \Filament\Forms\Components\Select::make('assigned_by')
                        ->label(__('Assigned By'))
                        ->options(fn () => User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'supervisor']))->pluck('name', 'id'))
                        ->searchable()
                        ->default(auth()->id()),

                    \Filament\Forms\Components\Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'assigned' => __('Assigned'),
                            'in_progress' => __('In Progress'),
                            'completed' => __('Completed'),
                            'reassigned' => __('Reassigned'),
                        ])
                        ->default('assigned')
                        ->required(),

                    \Filament\Forms\Components\DatePicker::make('due_date')
                        ->label(__('Due Date'))
                        ->ethiopic()
                        ->firstDayOfWeek(1)
                        ->closeOnDateSelection(),

                    \Filament\Forms\Components\Textarea::make('notes')
                        ->label(__('Assignment Notes'))
                        ->columnSpanFull(),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('complaint.ticket_number')
                    ->label(__('Ticket #'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('complaint.complaint_type')
                    ->label(__('Complaint Type'))
                    ->formatStateUsing(fn($state) => ucwords(str_replace('_', ' ', $state ?? ''))),

                Tables\Columns\TextColumn::make('officer.user.name')
                    ->label(__('Assigned Officer'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('assignedBy.name')
                    ->label(__('Assigned By')),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'assigned' => 'info',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'reassigned' => 'gray',
                        default => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('due_date')
                    ->label(__('Due Date'))
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Assigned On'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'assigned' => __('Assigned'),
                        'in_progress' => __('In Progress'),
                        'completed' => __('Completed'),
                        'reassigned' => __('Reassigned'),
                    ]),
            ])
            ->actions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCaseAssignments::route('/'),
            'create' => Pages\CreateCaseAssignment::route('/create'),
            'view' => Pages\ViewCaseAssignment::route('/{record}'),
            'edit' => Pages\EditCaseAssignment::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor'])
            || $user->can('assign_cases')
        );
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor'])
            || $user->can('assign_cases')
        );
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor'])
            || $user->can('assign_cases')
        );
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action'));
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->with(['complaint', 'officer.user', 'assignedBy']);

        if (! $user) {
            return $query;
        }

        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action')) {
            return $query;
        }

        if ($user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            return $query->where(function ($q) use ($user, $subCityId, $woredaId) {
                $q->where('assigned_by', $user->id)
                  ->orWhereHas('complaint', function ($cq) use ($subCityId, $woredaId) {
                      $cq->whereHas('assignedTo', function ($uq) use ($subCityId, $woredaId) {
                          if ($woredaId) {
                              $uq->where('woreda_id', $woredaId);
                          } elseif ($subCityId) {
                              $uq->where('sub_city_id', $subCityId);
                          }
                      });
                  });
            });
        }

        return $query;
    }
}
