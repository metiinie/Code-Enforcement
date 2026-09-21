<?php

namespace App\Filament\Resources;

use App\Models\UniformInventory;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Notifications\Notification;
use App\Filament\Resources\UniformInventories\Pages;

class UniformInventoryResource extends Resource
{
    protected static ?string $model = UniformInventory::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';
    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Human Resources');
    }

    public static function getNavigationLabel(): string
    {
        return __('Uniform Inventory');
    }

    public static function getModelLabel(): string
    {
        return __('Uniform Inventory');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Uniform Inventory');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->schema([
            \Filament\Schemas\Components\Section::make(__('Item Details'))
                ->schema([
                    \Filament\Forms\Components\TextInput::make('item_name')
                        ->label(__('Item Name (English)'))
                        ->required()
                        ->maxLength(255),

                    \Filament\Forms\Components\TextInput::make('item_name_am')
                        ->label(__('Item Name (Amharic)'))
                        ->maxLength(255),

                    \Filament\Forms\Components\Select::make('category')
                        ->label(__('Category'))
                        ->options([
                            'uniform_top' => __('Uniform Top / Shirt'),
                            'uniform_bottom' => __('Uniform Pants / Skirt'),
                            'footwear' => __('Footwear'),
                            'headgear' => __('Headgear / Cap'),
                            'belt_accessories' => __('Belts & Accessories'),
                            'winter_gear' => __('Winter Gear'),
                            'protective_equipment' => __('Protective Equipment'),
                            'other' => __('Other'),
                        ])
                        ->required(),

                    \Filament\Forms\Components\TextInput::make('size')
                        ->label(__('Size'))
                        ->maxLength(20)
                        ->placeholder(__('e.g. M, L, XL, 42')),

                    \Filament\Forms\Components\TextInput::make('quantity_in_stock')
                        ->label(__('Quantity in Stock'))
                        ->numeric()
                        ->required()
                        ->minValue(0),

                    \Filament\Forms\Components\TextInput::make('min_stock_level')
                        ->label(__('Minimum Stock Level'))
                        ->numeric()
                        ->default(10),

                    \Filament\Forms\Components\TextInput::make('unit')
                        ->label(__('Unit'))
                        ->default('pieces')
                        ->maxLength(30),

                    \Filament\Forms\Components\TextInput::make('location')
                        ->label(__('Storage Location'))
                        ->maxLength(100),

                    \Filament\Forms\Components\TextInput::make('supplier')
                        ->label(__('Supplier'))
                        ->maxLength(255),

                    \Filament\Forms\Components\TextInput::make('unit_cost')
                        ->label(__('Unit Cost (ETB)'))
                        ->numeric()
                        ->prefix('ETB')
                        ->nullable(),

                    \Filament\Forms\Components\Toggle::make('is_active')
                        ->label(__('Item Active / Available'))
                        ->default(true),

                    \Filament\Forms\Components\Textarea::make('notes')
                        ->label(__('Notes'))
                        ->columnSpanFull(),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('item_name')
                    ->label(__('Item'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn($state) => ucwords(str_replace('_', ' ', $state ?? ''))),

                Tables\Columns\TextColumn::make('size')
                    ->label(__('Size')),

                Tables\Columns\TextColumn::make('quantity_in_stock')
                    ->label(__('In Stock'))
                    ->sortable()
                    ->color(fn($record) => $record->quantity_in_stock <= $record->min_stock_level ? 'danger' : 'success'),

                Tables\Columns\TextColumn::make('min_stock_level')
                    ->label(__('Min Stock')),

                Tables\Columns\IconColumn::make('is_low_stock')
                    ->label(__('Low Stock'))
                    ->boolean()
                    ->getStateUsing(fn($record) => $record->quantity_in_stock <= $record->min_stock_level)
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->trueColor('danger')
                    ->falseIcon('heroicon-o-check-circle')
                    ->falseColor('success'),

                Tables\Columns\TextColumn::make('location')
                    ->label(__('Location')),

                Tables\Columns\TextColumn::make('supplier')
                    ->label(__('Supplier'))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')->options([
                    'uniform_top' => __('Uniform Top'),
                    'uniform_bottom' => __('Uniform Bottom'),
                    'footwear' => __('Footwear'),
                    'headgear' => __('Headgear'),
                    'belt_accessories' => __('Accessories'),
                    'protective_equipment' => __('Protective Equipment'),
                ]),
            ])
            ->defaultSort('quantity_in_stock')
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $lowStock = cache()->remember('uniform_low_stock_count', 60, function () {
            return UniformInventory::whereColumn('quantity_in_stock', '<=', 'min_stock_level')->count();
        });

        return $lowStock > 0 ? (string) $lowStock : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUniformInventories::route('/'),
            'create' => Pages\CreateUniformInventory::route('/create'),
            'edit' => Pages\EditUniformInventory::route('/{record}/edit'),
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
