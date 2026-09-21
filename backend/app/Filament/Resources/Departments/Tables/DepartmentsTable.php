<?php

namespace App\Filament\Resources\Departments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;

class DepartmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                \Filament\Tables\Columns\TextColumn::make('code')
                    ->label(__('Code'))
                    ->searchable()
                    ->sortable()
                    ->hidden(),

                \Filament\Tables\Columns\TextColumn::make('name_am')
                    ->label(__('Name (Amharic)'))
                    ->searchable(),

                \Filament\Tables\Columns\TextColumn::make('name_en')
                    ->label(__('Name (English)'))
                    ->searchable(),

                \Filament\Tables\Columns\TextColumn::make('headOfDepartment.name')
                    ->label(__('Head of Department'))
                    ->default(__('Not Assigned')),

                \Filament\Tables\Columns\TextColumn::make('officers_count')
                    ->label(__('Officers'))
                    ->counts('officers'),

                \Filament\Tables\Columns\TextColumn::make('complaints_count')
                    ->label(__('Active Cases'))
                    ->counts('complaints'),
                    
                \Filament\Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn () => auth()->user()->hasAnyRole(['super_admin', 'admin'])),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()->hasAnyRole(['super_admin', 'admin'])),
                ]),
            ]);
    }
}
