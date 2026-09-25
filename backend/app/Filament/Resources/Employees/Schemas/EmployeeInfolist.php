<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class EmployeeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make(__('Employee Details'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('Personal Information'))
                            ->schema([
                                Section::make(__('Name Details'))
                                    ->schema([
                                        TextEntry::make('first_name_am')->label(__('First Name (Amharic)')),
                                        TextEntry::make('last_name_am')->label(__('Last Name (Amharic)')),
                                        TextEntry::make('first_name_en')->label(__('First Name (English)')),
                                        TextEntry::make('last_name_en')->label(__('Last Name (English)')),
                                    ])->columns(2),

                                Section::make(__('Basic & Contact'))
                                    ->schema([
                                        TextEntry::make('gender'),
                                        TextEntry::make('age'),
                                        TextEntry::make('birth_date')->date(),
                                        TextEntry::make('birthplace'),
                                        TextEntry::make('email'),
                                        TextEntry::make('phone'),
                                        TextEntry::make('emergency_contact'),
                                    ])->columns(2),

                                Section::make(__('Identification'))
                                    ->schema([
                                        TextEntry::make('national_id')->label(__('National ID')),
                                        TextEntry::make('ethio_coder')->label(__('Ethio Coder ID')),
                                    ])->columns(2),
                            ]),

                        Tab::make(__('Location'))
                            ->schema([
                                TextEntry::make('subCity.name_am')->label(__('Sub City')),
                                TextEntry::make('woreda.name_am')->label(__('Woreda')),
                                TextEntry::make('kebele'),
                                TextEntry::make('house_number'),
                            ])->columns(2),

                        Tab::make(__('Employment'))
                            ->schema([
                                TextEntry::make('employee_id')->label(__('Employee ID')),
                                TextEntry::make('position'),
                                TextEntry::make('rank')->badge(),
                                TextEntry::make('employee_type'),
                                TextEntry::make('salary')->money('ETB'),
                                TextEntry::make('hire_date')->date(),
                                TextEntry::make('status')
                                    ->badge()
                                    ->color(fn ($state) => match ($state) {
                                        'active' => 'success',
                                        'suspended' => 'danger',
                                        default => 'gray',
                                    }),
                                TextEntry::make('suspension_reason')
                                    ->visible(fn ($record) => $record->status === 'suspended'),
                                TextEntry::make('suspension_date')
                                    ->date()
                                    ->visible(fn ($record) => $record->status === 'suspended'),
                            ])->columns(2),

                        Tab::make(__('Education & Training'))
                            ->schema([
                                Section::make(__('Education'))
                                    ->schema([
                                        TextEntry::make('education_level'),
                                        TextEntry::make('field_of_study'),
                                        TextEntry::make('institution'),
                                    ])->columns(2),
                                Section::make(__('Training'))
                                    ->schema([
                                        TextEntry::make('training_round'),
                                        TextEntry::make('last_training_date')->date(),
                                        TextEntry::make('training_notes')->columnSpanFull(),
                                    ])->columns(2),
                            ]),

                        Tab::make(__('Uniform Sizes'))
                            ->schema([
                                TextEntry::make('shirt_size'),
                                TextEntry::make('pant_size'),
                                TextEntry::make('shoe_size_casual'),
                                TextEntry::make('shoe_size_leather'),
                                TextEntry::make('hat_size'),
                                TextEntry::make('cloth_size'),
                                TextEntry::make('rain_cloth_size'),
                                TextEntry::make('jacket_size'),
                                TextEntry::make('t_shirt_size'),
                            ])->columns(3),
                    ]),
            ]);
    }
}
