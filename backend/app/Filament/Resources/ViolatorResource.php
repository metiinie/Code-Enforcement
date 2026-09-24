<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ViolatorResource\Pages;
use App\Filament\Resources\ViolatorResource\RelationManagers\ViolationRecordsRelationManager;
use App\Models\SubCity;
use App\Models\Violator;
use App\Models\Woreda;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViolatorResource extends Resource
{
    protected static ?string $model = Violator::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Penalty & Action');
    }

    public static function getNavigationLabel(): string
    {
        return __('Violators');
    }

    public static function getModelLabel(): string
    {
        return __('Violator');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Violators');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('Violator Information'))
                ->schema([
                    Forms\Components\Select::make('type')
                        ->label(__('Type'))
                        ->options([
                            'individual' => __('Individual'),
                            'organization' => __('Organization'),
                        ])
                        ->default('individual')
                        ->required()
                        ->live(),
                    Forms\Components\TextInput::make('full_name_am')
                        ->label(__('Full Name (Amharic)'))
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('full_name_en')
                        ->label(__('Full Name (English)'))
                        ->maxLength(255),
                    Forms\Components\TextInput::make('phone')
                        ->label(__('Phone'))
                        ->tel()
                        ->maxLength(20),
                    Forms\Components\TextInput::make('id_number')
                        ->label(__('ID Number'))
                        ->maxLength(50),
                ])
                ->columns(2),

            Section::make(__('Address'))
                ->schema([
                    Forms\Components\Select::make('sub_city_id')
                        ->label(__('Sub-City'))
                        ->options(fn () => SubCity::pluck('name_am', 'id'))
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('woreda_id', null)),
                    Forms\Components\Select::make('woreda_id')
                        ->label(__('Woreda'))
                        ->options(fn (Get $get) => $get('sub_city_id')
                            ? Woreda::where('sub_city_id', $get('sub_city_id'))->pluck('name_am', 'id')
                            : []
                        )
                        ->searchable(),
                    Forms\Components\TextInput::make('specific_location')
                        ->label(__('Specific Location'))
                        ->maxLength(255),
                    Forms\Components\TextInput::make('house_number')
                        ->label(__('House Number'))
                        ->maxLength(50),
                ])
                ->columns(2),

            Section::make(__('Additional'))
                ->schema([
                    Forms\Components\Textarea::make('notes')
                        ->label(__('Notes'))
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ])
                ->collapsed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('full_name_am')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'individual' => __('Individual'),
                        'organization' => __('Organization'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'individual' => 'info',
                        'organization' => 'warning',
                        default => 'secondary',
                    }),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('Phone'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('subCity.name_am')
                    ->label(__('Sub-City'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('woreda.name_am')
                    ->label(__('Woreda'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('violation_records_count')
                    ->label(__('Violations'))
                    ->counts('violationRecords')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'individual' => __('Individual'),
                        'organization' => __('Organization'),
                    ]),
                Tables\Filters\SelectFilter::make('sub_city_id')
                    ->label(__('Sub-City'))
                    ->options(fn () => SubCity::pluck('name_am', 'id')),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
            ])
            ->bulkActions([
                Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ViolationRecordsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListViolators::route('/'),
            'create' => Pages\CreateViolator::route('/create'),
            'view' => Pages\ViewViolator::route('/{record}'),
            'edit' => Pages\EditViolator::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('manage_penalty_action')
            || $user->can('manage_violators')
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
            || $user->can('manage_penalty_action')
            || $user->can('manage_violators')
        );
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('manage_penalty_action')
            || $user->can('manage_violators')
        );
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole(['admin', 'super_admin']) || $user->can('manage_penalty_action'));
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery()->with(['subCity', 'woreda']);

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

            return $query->where(function (Builder $q) use ($user, $subCityId, $woredaId) {
                $q->when($subCityId, fn (Builder $sub) => $sub->where('sub_city_id', $subCityId))
                  ->when($woredaId, fn (Builder $sub) => $sub->where('woreda_id', $woredaId));

                $q->orWhereHas('violationRecords', fn (Builder $sub) => $sub->where('reported_by', $user->id));
            });
        }

        return $query;
    }
}
