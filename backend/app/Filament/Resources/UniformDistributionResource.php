<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UniformDistributions\Pages;
use App\Models\UniformDistribution;
use App\Models\Employee;
use App\Models\User;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class UniformDistributionResource extends Resource
{
    protected static ?string $model = UniformDistribution::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('Human Resources');
    }

    public static function getNavigationLabel(): string
    {
        return __('Uniform Distribution');
    }

    public static function getModelLabel(): string
    {
        return __('Uniform Distribution');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Uniform Distribution');
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        return $query->whereHas('employee', function ($q) use ($user) {
            if ($user->hasRole('admin')) {
                $subCityId = \App\Helpers\JurisdictionHelper::getSubCityId($user);
                $q->where('sub_city_id', $subCityId);
            } elseif ($user->hasRole('woreda_coordinator')) {
                $woredaId = \App\Helpers\JurisdictionHelper::getWoredaId($user);
                $q->where('woreda_id', $woredaId);
            }
        });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->schema([
                Section::make(__('Distribution Details'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(__('Employee'))
                            ->relationship('employee', 'first_name_en')
                            ->getOptionLabelFromRecordUsing(fn($record) => "{$record->first_name_en} {$record->last_name_en} ({$record->employee_id})")
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('item_type')
                            ->label(__('Item Type'))
                            ->options([
                                'shirt' => __('Shirt'),
                                'pant' => __('Pant'),
                                'jacket' => __('Jacket'),
                                'rain_coat' => __('Rain Coat'),
                                't_shirt' => __('T-Shirt'),
                                'hat' => __('Hat'),
                                'shoe_casual' => __('Shoe Casual'),
                                'shoe_leather' => __('Shoe Leather'),
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('size')
                            ->label(__('Size'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('quantity')
                            ->label(__('Quantity'))
                            ->numeric()
                            ->default(1)
                            ->required()
                            ->minValue(1),

                        Forms\Components\DatePicker::make('distribution_date')
                            ->label(__('Distribution Date'))
                            ->default(now())
                            ->required(),

                        Forms\Components\Select::make('distribution_type')
                            ->label(__('Distribution Type'))
                            ->options([
                                'new' => __('New Issue'),
                                'replacement' => __('Replacement'),
                                'additional' => __('Additional'),
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('reason')
                            ->label(__('Reason'))
                            ->maxLength(255),

                        Forms\Components\Select::make('issued_by')
                            ->label(__('Issued By'))
                            ->options(User::pluck('name', 'id'))
                            ->searchable()
                            ->default(auth()->id())
                            ->required(),

                        Forms\Components\Textarea::make('notes')
                            ->label(__('Notes'))
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ])->columns(1)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_id')
                    ->label(__('Emp ID'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(__('Employee'))
                    ->getStateUsing(fn($record) => "{$record->employee->first_name_en} {$record->employee->last_name_en}")
                    ->searchable(['first_name_en', 'last_name_en']),

                Tables\Columns\TextColumn::make('item_type')
                    ->label(__('Item'))
                    ->badge()
                    ->formatStateUsing(fn($state) => ucfirst(str_replace('_', ' ', $state))),

                Tables\Columns\TextColumn::make('size')
                    ->label(__('Size')),

                Tables\Columns\TextColumn::make('quantity')
                    ->label(__('Qty'))
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('distribution_date')
                    ->label(__('Date'))
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('distribution_type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'new' => 'success',
                        'replacement' => 'warning',
                        'additional' => 'info',
                        default => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('issuedBy.name')
                    ->label(__('Issued By'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('item_type')
                    ->options([
                        'shirt' => __('Shirt'),
                        'pant' => __('Pant'),
                        'jacket' => __('Jacket'),
                        'rain_coat' => __('Rain Coat'),
                        't_shirt' => __('T-Shirt'),
                        'hat' => __('Hat'),
                        'shoe_casual' => __('Shoe Casual'),
                        'shoe_leather' => __('Shoe Leather'),
                    ]),
                Tables\Filters\SelectFilter::make('distribution_type')
                    ->options([
                        'new' => __('New'),
                        'replacement' => __('Replacement'),
                        'additional' => __('Additional'),
                    ]),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => Pages\ListUniformDistributions::route('/'),
            'create' => Pages\CreateUniformDistribution::route('/create'),
            'view' => Pages\ViewUniformDistribution::route('/{record}'),
            'edit' => Pages\EditUniformDistribution::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return (bool) $user && (
            $user->hasAnyRole(['admin', 'super_admin'])
            || $user->can('manage_inventory')
        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }
}
