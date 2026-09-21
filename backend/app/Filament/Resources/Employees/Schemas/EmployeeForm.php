<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Section;
use App\Models\SubCity;
use App\Models\Woreda;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->schema([
                Tabs::make(__('Employee Information'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('Personal Information'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                Section::make(__('Name in Amharic'))
                                    ->schema([
                                        \Filament\Forms\Components\TextInput::make('first_name_am')
                                            ->label(__('First Name (Amharic)'))
                                            ->required()
                                            ->maxLength(255),
                                        \Filament\Forms\Components\TextInput::make('last_name_am')
                                            ->label(__('Last Name (Amharic)'))
                                            ->required()
                                            ->maxLength(255),
                                    ])->columns(2),

                                Section::make(__('Name in English'))
                                    ->schema([
                                        \Filament\Forms\Components\TextInput::make('first_name_en')
                                            ->label(__('First Name (English)'))
                                            ->maxLength(255),
                                        \Filament\Forms\Components\TextInput::make('last_name_en')
                                            ->label(__('Last Name (English)'))
                                            ->maxLength(255),
                                    ])->columns(2),

                                Section::make(__('Basic Information'))
                                    ->schema([
                                        \Filament\Forms\Components\Select::make('gender')
                                            ->options([
                                                'male' => __('Male')),
                                                'female' => __('Female')),
                                            ])
                                            ->required(),
                                        \Filament\Forms\Components\TextInput::make('age')
                                            ->numeric()
                                            ->required()
                                            ->minValue(18)
                                            ->maxValue(100),
                                        \Filament\Forms\Components\DatePicker::make('birth_date')
                                            ->required()
                                            ->maxDate(now()),
                                        \Filament\Forms\Components\TextInput::make('birthplace')
                                            ->required()
                                            ->maxLength(255),
                                    ])->columns(2),

                                Section::make(__('Contact Information'))
                                    ->schema([
                                        \Filament\Forms\Components\TextInput::make('email')
                                            ->email()
                                            ->required()
                                            ->maxLength(255),
                                        \Filament\Forms\Components\TextInput::make('phone')
                                            ->required()
                                            ->tel()
                                            ->maxLength(20),
                                        \Filament\Forms\Components\TextInput::make('emergency_contact')
                                            ->tel()
                                            ->maxLength(20),
                                    ])->columns(2),

                                Section::make(__('Identification'))
                                    ->schema([
                                        \Filament\Forms\Components\TextInput::make('national_id')
                                            ->label(__('National ID / Driver License'))
                                            ->maxLength(255),
                                        \Filament\Forms\Components\TextInput::make('ethio_coder')
                                            ->label(__('Ethio Coder ID'))
                                            ->maxLength(255),
                                    ])->columns(2),
                            ]),

                        Tab::make(__('Location'))
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                \Filament\Forms\Components\Select::make('sub_city_id')
                                    ->label(__('Sub City'))
                                    ->options(\App\Models\SubCity::all()->pluck('name_am', 'id'))
                                    ->required()
                                    ->reactive(),

                                \Filament\Forms\Components\Select::make('woreda_id')
                                    ->label(__('Woreda'))
                                    ->options(function (callable $get) {
                                        $subCityId = $get('sub_city_id');
                                        if ($subCityId) {
                                            return \App\Models\Woreda::where('sub_city_id', $subCityId)
                                                ->pluck('name_am', 'id');
                                        }
                                        return [];
                                    })
                                    ->required(),

                                \Filament\Forms\Components\TextInput::make('kebele')
                                    ->label(__('Kebele'))
                                    ->maxLength(255),

                                \Filament\Forms\Components\TextInput::make('house_number')
                                    ->label(__('House Number'))
                                    ->maxLength(255),
                            ])->columns(2),

                        Tab::make(__('Employment'))
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                \Filament\Forms\Components\TextInput::make('employee_id')
                                    ->label(__('Employee ID'))
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(50),

                                \Filament\Forms\Components\TextInput::make('position')
                                    ->label(__('Position'))
                                    ->required()
                                    ->maxLength(255),

                                \Filament\Forms\Components\Select::make('rank')
                                    ->options([
                                        'officer' => __('Officer'),
                                        'senior_officer' => __('Senior Officer'),
                                        'supervisor' => __('Supervisor'),
                                        'manager' => __('Manager'),
                                        'director' => __('Director'),
                                    ]),

                                \Filament\Forms\Components\Select::make('employee_type')
                                    ->options([
                                        'permanent' => __('Permanent'),
                                        'contract' => __('Contract'),
                                        'temporary' => __('Temporary'),
                                    ]),

                                \Filament\Forms\Components\TextInput::make('salary')
                                    ->numeric()
                                    ->prefix('ETB'),

                                \Filament\Forms\Components\DatePicker::make('hire_date')
                                    ->required(),

                                \Filament\Forms\Components\Select::make('status')
                                    ->options([
                                        'active' => __('Active'),
                                        'inactive' => __('Inactive'),
                                        'on_leave' => __('On Leave'),
                                        'terminated' => __('Terminated'),
                                        'suspended' => __('Suspended'),
                                    ])
                                    ->required()
                                    ->default('active')
                                    ->reactive(),

                                \Filament\Forms\Components\Toggle::make('is_suspended_payment')
                                    ->label(__('Suspend Payment?'))
                                    ->visible(fn($get) => $get('status') === 'suspended'),

                                \Filament\Forms\Components\TextInput::make('suspension_reason')
                                    ->visible(fn($get) => $get('status') === 'suspended'),

                                \Filament\Forms\Components\DatePicker::make('suspension_date')
                                    ->visible(fn($get) => $get('status') === 'suspended'),

                            ])->columns(2),

                        Tab::make(__('Education'))
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                \Filament\Forms\Components\Select::make('education_level')
                                    ->options([
                                        'high_school' => __('High School'),
                                        'certificate' => __('Certificate'),
                                        'diploma' => __('Diploma'),
                                        'degree' => __('Bachelor\'s Degree'),
                                        'masters' => __('Master\'s Degree'),
                                        'phd' => __('PHD'),
                                    ]),
                                \Filament\Forms\Components\TextInput::make('field_of_study')
                                    ->maxLength(255),
                                \Filament\Forms\Components\TextInput::make('institution')
                                    ->label(__('Educational Institution'))
                                    ->maxLength(255),
                            ])->columns(2),

                        Tab::make(__('Uniform Sizes'))
                            ->icon('heroicon-o-puzzle-piece')
                            ->schema([
                                \Filament\Forms\Components\TextInput::make('shirt_size')->label(__('Shirt Size')),
                                \Filament\Forms\Components\TextInput::make('pant_size')->label(__('Pant Size')),
                                \Filament\Forms\Components\TextInput::make('shoe_size_casual')->label(__('Shoe Size (Casual)')),
                                \Filament\Forms\Components\TextInput::make('shoe_size_leather')->label(__('Shoe Size (Leather)')),
                                \Filament\Forms\Components\TextInput::make('hat_size')->label(__('Hat Size')),
                                \Filament\Forms\Components\TextInput::make('cloth_size')->label(__('Cloth Size')),
                                \Filament\Forms\Components\TextInput::make('rain_cloth_size')->label(__('Rain Cloth Size')),
                                \Filament\Forms\Components\TextInput::make('jacket_size')->label(__('Jacket Size')),
                                \Filament\Forms\Components\TextInput::make('t_shirt_size')->label(__('T-Shirt Size')),
                            ])->columns(3),

                        Tab::make(__('Training'))
                            ->icon('heroicon-o-academic-cap') // or another icon
                            ->schema([
                                \Filament\Forms\Components\TextInput::make('training_round')
                                    ->numeric(),
                                \Filament\Forms\Components\DatePicker::make('last_training_date'),
                                \Filament\Forms\Components\Textarea::make('training_notes')
                                    ->columnSpanFull(),
                            ])->columns(2),
                    ]),
            ]);
    }
}
