<?php

namespace App\Filament\Resources;

use App\Models\Escalation;
use App\Models\Complaint;
use App\Models\User;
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
            \Filament\Schemas\Components\Section::make(__('Escalation Details'))
                ->schema([
                    \Filament\Forms\Components\Select::make('complaint_id')
                        ->label(__('Complaint'))
                        ->options(fn () => Complaint::pluck('ticket_number', 'id'))
                        ->searchable()
                        ->required(),

                    \Filament\Forms\Components\Select::make('escalated_by')
                        ->label(__('Escalated By'))
                        ->options(fn () => User::pluck('name', 'id'))
                        ->searchable()
                        ->default(auth()->id()),

                    \Filament\Forms\Components\Select::make('escalated_to')
                        ->label(__('Escalated To'))
                        ->options(fn () => User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'supervisor', 'director']))->pluck('name', 'id'))
                        ->searchable()
                        ->required(),

                    \Filament\Forms\Components\Select::make('level')
                        ->label(__('Escalation Level'))
                        ->options([
                            '1' => __('Level 1 — Team Lead'),
                            '2' => __('Level 2 — Supervisor'),
                            '3' => __('Level 3 — Director'),
                            '4' => __('Level 4 — Commissioner'),
                        ])
                        ->required(),

                    \Filament\Forms\Components\Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'open' => __('Open'),
                            'in_review' => __('In Review'),
                            'resolved' => __('Resolved'),
                            'closed' => __('Closed'),
                        ])
                        ->default('open')
                        ->required(),

                    \Filament\Forms\Components\Textarea::make('reason')
                        ->label(__('Reason for Escalation'))
                        ->required()
                        ->columnSpanFull(),

                    \Filament\Forms\Components\Textarea::make('notes')
                        ->label(__('Additional Notes'))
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

                Tables\Columns\TextColumn::make('escalatedBy.name')
                    ->label(__('Escalated By')),

                Tables\Columns\TextColumn::make('escalatedTo.name')
                    ->label(__('Escalated To')),

                Tables\Columns\TextColumn::make('level')
                    ->label(__('Level'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => __('Level') . ' ' . $state),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'open' => 'danger',
                        'in_review' => 'warning',
                        'resolved' => 'success',
                        'closed' => 'gray',
                        default => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Escalated On'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'open' => __('Open'),
                        'in_review' => __('In Review'),
                        'resolved' => __('Resolved'),
                        'closed' => __('Closed'),
                    ]),
                SelectFilter::make('level')
                    ->label(__('Level'))
                    ->options([
                        '1' => __('Level') . ' 1',
                        '2' => __('Level') . ' 2',
                        '3' => __('Level') . ' 3',
                        '4' => __('Level') . ' 4',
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
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor'])
            || $user->can('escalate_to_court')
            || $user->can('escalate_to_task_force')
        );
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor'])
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

        if ($user->hasRole('supervisor')) {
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
        $query = parent::getEloquentQuery()->with(['complaint', 'escalatedBy', 'escalatedTo']);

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
                  });
            });
        }

        return $query->where('escalated_by', $user->id);
    }
}
