<?php

namespace App\Filament\Resources;

use App\Models\Escalation;
use App\Models\Complaint;
use App\Models\ViolationRecord;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use App\Filament\Resources\Escalations\Pages;
use Illuminate\Database\Eloquent\Builder;

class EscalationResource extends Resource
{
    protected static ?string $model = Escalation::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-up';
    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Case Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Escalations');
    }

    public static function getModelLabel(): string
    {
        return __('Escalation');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Escalations');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->schema([
            Section::make(__('Escalation Scope & Target'))
                ->schema([
                    Select::make('escalatable_type')
                        ->label(__('Escalation Target Type'))
                        ->options([
                            Complaint::class       => __('Citizen Grievance / Complaint'),
                            ViolationRecord::class => __('Code Violation / Legal Sanction'),
                        ])
                        ->default(Complaint::class)
                        ->live()
                        ->required(),

                    Select::make('escalatable_id')
                        ->label(__('Select Target Record'))
                        ->options(function (Get $get) {
                            $type = $get('escalatable_type') ?? Complaint::class;
                            $user = auth()->user();
                            $subCityId = $user ? \App\Helpers\JurisdictionHelper::getSubCityId($user) : null;

                            if ($type === ViolationRecord::class) {
                                return ViolationRecord::query()
                                    ->with(['violator', 'violationType'])
                                    ->when($user && $user->hasRole('supervisor') && $subCityId, fn ($q) => $q->where('sub_city_id', $subCityId))
                                    ->latest()
                                    ->take(50)
                                    ->get()
                                    ->mapWithKeys(fn ($vr) => [
                                        $vr->id => sprintf(
                                            '#%d — %s (%s) [%s]',
                                            $vr->id,
                                            $vr->violator?->full_name_am ?? 'Unknown Violator',
                                            $vr->violationType?->name_am ?? 'Violation',
                                            $vr->status
                                        ),
                                    ]);
                            }

                            return Complaint::query()
                                ->when($user && $user->hasRole('supervisor') && $subCityId, fn ($q) => $q->where(fn ($sq) => $sq->where('sub_city_id', $subCityId)->orWhereNull('sub_city_id')))
                                ->latest()
                                ->take(50)
                                ->get()
                                ->mapWithKeys(fn ($c) => [
                                    $c->id => sprintf('%s — %s (%s)', $c->ticket_number, $c->full_name, $c->status),
                                ]);
                        })
                        ->searchable()
                        ->required(),

                    Select::make('escalation_type')
                        ->label(__('Escalation Channel / Nature'))
                        ->options(fn (Get $get) => $get('escalatable_type') === ViolationRecord::class ? [
                            Escalation::TYPE_COURT      => __('Municipal Court Prosecution'),
                            Escalation::TYPE_TASK_FORCE => __('Inter-Agency Joint Task Force'),
                        ] : [
                            Escalation::TYPE_ADMINISTRATIVE => __('Administrative Grievance Review'),
                        ])
                        ->default(fn (Get $get) => $get('escalatable_type') === ViolationRecord::class ? Escalation::TYPE_COURT : Escalation::TYPE_ADMINISTRATIVE)
                        ->live()
                        ->required(),

                    TextInput::make('court_case_number')
                        ->label(__('Court Case / Docket Number or Partner Agency'))
                        ->visible(fn (Get $get) => $get('escalatable_type') === ViolationRecord::class)
                        ->required(fn (Get $get) => $get('escalatable_type') === ViolationRecord::class)
                        ->placeholder('e.g. AA-CR-2026-9012 or Federal Police / Revenue Unit'),

                    DatePicker::make('hearing_date')
                        ->label(__('Scheduled Court Hearing Date'))
                        ->visible(fn (Get $get) => $get('escalation_type') === Escalation::TYPE_COURT)
                        ->ethiopic()
                        ->closeOnDateSelection(),

                    Select::make('level')
                        ->label(__('Administrative Review Tier'))
                        ->visible(fn (Get $get) => $get('escalatable_type') === Complaint::class)
                        ->options([
                            1 => __('Level 1 — Team Lead'),
                            2 => __('Level 2 — Supervisor'),
                            3 => __('Level 3 — Director'),
                            4 => __('Level 4 — Commissioner'),
                        ])
                        ->default(1),

                    Select::make('escalated_to')
                        ->label(__('Escalate To Official'))
                        ->visible(fn (Get $get) => $get('escalatable_type') === Complaint::class)
                        ->options(fn () => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'supervisor', 'call_center_manager']))->pluck('name', 'id'))
                        ->searchable(),

                    Select::make('escalated_by')
                        ->label(__('Escalated By'))
                        ->options(fn () => User::pluck('name', 'id'))
                        ->searchable()
                        ->default(auth()->id()),

                    Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'open'      => __('Open'),
                            'in_review' => __('In Review'),
                            'resolved'  => __('Resolved'),
                            'closed'    => __('Closed'),
                        ])
                        ->default('open')
                        ->required(),

                    Textarea::make('reason')
                        ->label(__('Reason for Escalation'))
                        ->required()
                        ->columnSpanFull(),

                    Textarea::make('notes')
                        ->label(__('Additional Legal / Case Notes'))
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('escalatable_type')
                    ->label(__('Target Category'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === ViolationRecord::class || $state === 'App\\Models\\ViolationRecord' ? __('Code Violation') : __('Grievance'))
                    ->color(fn ($state) => $state === ViolationRecord::class || $state === 'App\\Models\\ViolationRecord' ? 'danger' : 'info'),

                Tables\Columns\TextColumn::make('target_display')
                    ->label(__('Target Record'))
                    ->state(function (Escalation $record) {
                        if ($record->escalatable_type === ViolationRecord::class || $record->escalatable_type === 'App\\Models\\ViolationRecord') {
                            $vr = $record->violationRecord;
                            return $vr ? sprintf('VR #%d (%s)', $vr->id, $vr->violator?->full_name_am ?? 'Violator') : 'VR #' . $record->escalatable_id;
                        }
                        return $record->complaint?->ticket_number ?? 'CMP #' . ($record->complaint_id ?? $record->escalatable_id);
                    })
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->whereHas('complaint', fn ($q) => $q->where('ticket_number', 'like', "%{$search}%"))
                              ->orWhere('court_case_number', 'like', "%{$search}%");
                    })
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('escalation_type')
                    ->label(__('Channel'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        Escalation::TYPE_COURT          => __('Court Action'),
                        Escalation::TYPE_TASK_FORCE     => __('Task Force'),
                        Escalation::TYPE_ADMINISTRATIVE => __('Admin Appeal'),
                        default                         => ucfirst(str_replace('_', ' ', $state ?? 'appeal')),
                    })
                    ->color(fn ($state) => match ($state) {
                        Escalation::TYPE_COURT          => 'danger',
                        Escalation::TYPE_TASK_FORCE     => 'warning',
                        Escalation::TYPE_ADMINISTRATIVE => 'info',
                        default                         => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('court_case_number')
                    ->label(__('Docket / Partner'))
                    ->default('—')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('level')
                    ->label(__('Level'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? __('Level') . ' ' . $state : '—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('escalatedBy.name')
                    ->label(__('Escalated By')),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'open'      => 'danger',
                        'in_review' => 'warning',
                        'resolved'  => 'success',
                        'closed'    => 'gray',
                        default     => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Escalated On'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('escalation_type')
                    ->label(__('Channel'))
                    ->options([
                        Escalation::TYPE_COURT          => __('Municipal Court'),
                        Escalation::TYPE_TASK_FORCE     => __('Joint Task Force'),
                        Escalation::TYPE_ADMINISTRATIVE => __('Administrative Review'),
                    ]),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'open'      => __('Open'),
                        'in_review' => __('In Review'),
                        'resolved'  => __('Resolved'),
                        'closed'    => __('Closed'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEscalations::route('/'),
            'create' => Pages\CreateEscalation::route('/create'),
            'view' => Pages\ViewEscalation::route('/{record}'),
            'edit' => Pages\EditEscalation::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'enforcement_officer'])
            || $user->can('escalate_to_court')
            || $user->can('escalate_to_task_force')
        );
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor', 'enforcement_officer'])
            || $user->can('escalate_to_court')
            || $user->can('escalate_to_task_force')
        );
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action')) {
            return true;
        }

        if ($user->hasRole('supervisor') || $user->hasRole('enforcement_officer')) {
            return true;
        }

        if ($record->escalated_by === $user->id) {
            return true;
        }

        return false;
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
        $query = parent::getEloquentQuery()->with(['complaint', 'violationRecord.violator', 'escalatedBy', 'escalatedTo']);

        if (! $user) {
            return $query;
        }

        if ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action')) {
            return $query;
        }

        if ($user->hasRole('supervisor')) {
            $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
            $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);

            return $query->where(function (Builder $q) use ($user, $subCityId, $woredaId) {
                $q->where('escalated_by', $user->id)
                  ->orWhere('escalated_to', $user->id)
                  ->orWhereHas('complaint', function (Builder $cq) use ($subCityId, $woredaId) {
                      if ($woredaId) {
                          $cq->where('woreda_id', $woredaId);
                      } elseif ($subCityId) {
                          $cq->where('sub_city_id', $subCityId);
                      }
                  })
                  ->orWhereHas('violationRecord', function (Builder $vq) use ($subCityId, $woredaId) {
                      if ($woredaId) {
                          $vq->where('woreda_id', $woredaId);
                      } elseif ($subCityId) {
                          $vq->where('sub_city_id', $subCityId);
                      }
                  });
            });
        }

        if ($user->hasRole('enforcement_officer')) {
            return $query->where(function (Builder $q) use ($user) {
                $q->where('escalated_by', $user->id)
                  ->orWhere('escalatable_type', ViolationRecord::class)
                  ->orWhere('escalatable_type', 'App\\Models\\ViolationRecord');
            });
        }

        return $query->where('escalated_by', $user->id);
    }
}
