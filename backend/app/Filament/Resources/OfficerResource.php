<?php

namespace App\Filament\Resources;

use App\Models\Officer;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Resources\Officers\Pages;

class OfficerResource extends Resource
{
    protected static ?string $model = Officer::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Human Resources');
    }

    public static function getNavigationLabel(): string
    {
        return __('Officers');
    }

    public static function getModelLabel(): string
    {
        return __('Officer');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Officers');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['department', 'user']);
        $user = auth()->user();

        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return $query;
        }

        return $query->whereHas('user', function (Builder $q) use ($user) {
            if ($user->hasRole('supervisor')) {
                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                $q->where('sub_city_id', $subCityId);
            } elseif ($user->hasRole('woreda_coordinator')) {
                $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                $q->where('woreda_id', $woredaId);
            } else {
                // For other roles, restrict to their own records if applicable
                $q->where('id', $user->id);
            }
        });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->schema([
            \Filament\Schemas\Components\Section::make(__('Officer Details'))
                ->schema([
                    \Filament\Forms\Components\TextInput::make('badge_number')
                        ->label(__('Badge Number'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(50),

                    \Filament\Forms\Components\Select::make('user_id')
                        ->label(__('Linked User Account'))
                        ->options(fn () => User::pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),

                    \Filament\Forms\Components\Select::make('department_id')
                        ->label(__('Department'))
                        ->options(fn () => Department::pluck('name_en', 'id'))
                        ->searchable()
                        ->required(),

                    \Filament\Forms\Components\TextInput::make('rank')
                        ->label(__('Rank (English)'))
                        ->required()
                        ->maxLength(100),

                    \Filament\Forms\Components\TextInput::make('rank_am')
                        ->label(__('Rank (Amharic)'))
                        ->maxLength(100),

                    \Filament\Forms\Components\Select::make('specialization')
                        ->label(__('Specialization'))
                        ->options([
                            'general' => __('General Law Enforcement'),
                            'financial_crimes' => __('Financial Crimes'),
                            'narcotics' => __('Narcotics'),
                            'traffic' => __('Traffic Enforcement'),
                            'cybercrime' => __('Cybercrime'),
                            'investigations' => __('Criminal Investigations'),
                            'administration' => __('Administration'),
                        ])
                        ->nullable(),

                    \Filament\Forms\Components\TextInput::make('phone')
                        ->label(__('Contact Phone'))
                        ->tel()
                        ->maxLength(20),

                    \Filament\Forms\Components\DatePicker::make('date_joined')
                        ->label(__('Date Joined')),

                    \Filament\Forms\Components\Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'active' => __('Active'),
                            'on_leave' => __('On Leave'),
                            'suspended' => __('Suspended'),
                            'retired' => __('Retired'),
                            'transferred' => __('Transferred'),
                        ])
                        ->required()
                        ->default('active'),

                    \Filament\Forms\Components\Textarea::make('notes')
                        ->label(__('Notes'))
                        ->maxLength(500)
                        ->columnSpanFull(),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('badge_number')
                    ->label(__('Badge #'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('Officer Name'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('rank')
                    ->label(__('Rank'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('department.name_en')
                    ->label(__('Department'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('specialization')
                    ->label(__('Specialization'))
                    ->formatStateUsing(fn($state) => ucwords(str_replace('_', ' ', $state ?? '')))
                    ->badge(),

                Tables\Columns\TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'active' => 'success',
                        'on_leave' => 'warning',
                        'suspended' => 'danger',
                        'retired', 'transferred' => 'gray',
                        default => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('date_joined')
                    ->label(__('Joined'))
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('department_id')
                    ->label(__('Department'))
                    ->options(fn () => Department::pluck('name_en', 'id')),

                SelectFilter::make('status')
                    ->options([
                        'active' => __('Active'),
                        'on_leave' => __('On Leave'),
                        'suspended' => __('Suspended'),
                        'retired' => __('Retired'),
                    ]),
            ])
            ->actions([
                EditAction::make(),
                ViewAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOfficers::route('/'),
            'create' => Pages\CreateOfficer::route('/create'),
            'view' => Pages\ViewOfficer::route('/{record}'),
            'edit' => Pages\EditOfficer::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin', 'supervisor'])
            || $user->can('manage_users')
        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }
}
