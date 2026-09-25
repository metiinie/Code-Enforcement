<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use App\Models\SubCity;
use App\Models\Woreda;

use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class EmployeeForm
{
    public static function getPersonalInformationSchema(): array
    {
        return [
            Section::make(__('Name in Amharic'))
                ->schema([
                    TextInput::make('first_name_am')
                        ->label(__('First Name (Amharic)'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('last_name_am')
                        ->label(__('Last Name (Amharic)'))
                        ->required()
                        ->maxLength(255),
                ])->columns(2),

            Section::make(__('Name in English'))
                ->schema([
                    TextInput::make('first_name_en')
                        ->label(__('First Name (English)'))
                        ->maxLength(255),
                    TextInput::make('last_name_en')
                        ->label(__('Last Name (English)'))
                        ->maxLength(255),
                ])->columns(2),

            Section::make(__('Basic Information'))
                ->schema([
                    Select::make('gender')
                        ->label(__('Gender'))
                        ->options([
                            'male' => __('Male'),
                            'female' => __('Female'),
                        ])
                        ->required(),
                    TextInput::make('age')
                        ->label(__('Age'))
                        ->numeric()
                        ->required()
                        ->minValue(18)
                        ->maxValue(100),
                    DatePicker::make('birth_date')
                        ->label(__('Birth Date'))
                        ->required()
                        ->maxDate(now()),
                    TextInput::make('birthplace')
                        ->label(__('Birthplace'))
                        ->required()
                        ->maxLength(255),
                ])->columns(2),

            Section::make(__('Contact Information'))
                ->schema([
                    TextInput::make('email')
                        ->label(__('Email'))
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label(__('Phone'))
                        ->required()
                        ->tel()
                        ->maxLength(20),
                    TextInput::make('emergency_contact')
                        ->label(__('Emergency Contact'))
                        ->tel()
                        ->maxLength(20),
                ])->columns(2),

            Section::make(__('Identification'))
                ->schema([
                    TextInput::make('national_id')
                        ->label(__('National ID / Driver License'))
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    TextInput::make('ethio_coder')
                        ->label(__('Ethio Coder ID'))
                        ->maxLength(255),
                ])->columns(2),
        ];
    }

    public static function getLocationSchema(): array
    {
        return [
            Select::make('sub_city_id')
                ->label(__('Sub City'))
                ->options(fn () => SubCity::pluck('name_am', 'id'))
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set, $state) {
                    $currentWoredaId = $get('woreda_id');
                    if ($currentWoredaId && $state) {
                        $woreda = Woreda::find($currentWoredaId);
                        if ($woreda && $woreda->sub_city_id != $state) {
                            $matching = Woreda::where('sub_city_id', $state)
                                ->where('name_am', $woreda->name_am)
                                ->value('id');
                            if ($matching) {
                                $set('woreda_id', $matching);
                                return;
                            }
                        }
                    }
                    $set('woreda_id', null);
                })
                ->required(),

            Select::make('woreda_id')
                ->label(__('Woreda'))
                ->options(function (Get $get) {
                    $subCityId = $get('sub_city_id');
                    if ($subCityId) {
                        return Woreda::where('sub_city_id', $subCityId)
                            ->pluck('name_am', 'id');
                    }
                    return Woreda::pluck('name_am', 'id');
                })
                ->afterStateHydrated(function (Get $get, Set $set, $state) {
                    $subCityId = $get('sub_city_id');
                    if ($state && $subCityId) {
                        $woreda = Woreda::find($state);
                        if ($woreda && $woreda->sub_city_id != $subCityId) {
                            $matching = Woreda::where('sub_city_id', $subCityId)
                                ->where('name_am', $woreda->name_am)
                                ->value('id');
                            if ($matching) {
                                $set('woreda_id', $matching);
                            }
                        }
                    }
                })
                ->searchable()
                ->preload()
                ->live()
                ->required(),

            TextInput::make('kebele')
                ->label(__('Kebele'))
                ->maxLength(255),

            TextInput::make('house_number')
                ->label(__('House Number'))
                ->maxLength(255),
        ];
    }

    public static function getEmploymentSchema(): array
    {
        return [
            TextInput::make('employee_id')
                ->label(__('Employee ID'))
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(50),

            TextInput::make('position')
                ->label(__('Position'))
                ->required()
                ->maxLength(255),

            Select::make('rank')
                ->label(__('Rank'))
                ->options([
                    'officer' => __('Officer (ኦፊሰር)'),
                    'senior_officer' => __('Senior Officer (ከፍተኛ ኦፊሰር)'),
                    'supervisor' => __('Supervisor (ተቆጣጣሪ)'),
                    'manager' => __('Manager (ስራ አስኪያጅ)'),
                    'director' => __('Director (ዳይሬክተር)'),
                ]),

            Select::make('employee_type')
                ->label(__('Employee Type'))
                ->options([
                    'para_military_officer' => __('Para Military Officer (የፓራሚሊተሪ ደንብ አስከባሪ)'),
                    'civil_employee' => __('Civil Employee (የሲቪል ሰራተኛ)'),
                    'district_para_military' => __('District Para Military (የዲስትሪክት ፓራሚሊተሪ)'),
                    'permanent' => __('Permanent (ቋሚ ሰራተኛ)'),
                    'contract' => __('Contract (ኮንትራት)'),
                    'temporary' => __('Temporary (ጊዜያዊ)'),
                ])
                ->default('para_military_officer')
                ->required(),

            TextInput::make('salary')
                ->label(__('Salary'))
                ->numeric()
                ->prefix('ETB'),

            DatePicker::make('hire_date')
                ->label(__('Hire Date'))
                ->required(),

            Select::make('status')
                ->label(__('Status'))
                ->options([
                    'active' => __('Active (ንቁ)'),
                    'inactive' => __('Inactive (የማይንቀሳቀስ)'),
                    'on_leave' => __('On Leave (በእረፍት ላይ)'),
                    'suspended' => __('Suspended (የታገደ)'),
                    'terminated' => __('Terminated (የተሰናበተ)'),
                    'retired' => __('Retired (በጡረታ የተገለለ)'),
                ])
                ->required()
                ->default('active')
                ->reactive(),

            Toggle::make('is_suspended_payment')
                ->label(__('Suspend Payment?'))
                ->visible(fn($get) => $get('status') === 'suspended'),

            TextInput::make('suspension_reason')
                ->label(__('Suspension Reason'))
                ->visible(fn($get) => $get('status') === 'suspended'),

            DatePicker::make('suspension_date')
                ->label(__('Suspension Date'))
                ->visible(fn($get) => $get('status') === 'suspended'),
        ];
    }

    public static function getEducationSchema(): array
    {
        return [
            Select::make('education_level')
                ->label(__('Education Level'))
                ->options([
                    'below_12' => __('Below Grade 12 (ከ12ኛ ክፍል በታች)'),
                    'complete_12' => __('Grade 12 Complete (12ኛ ክፍል ያጠናቀቀ)'),
                    'high_school' => __('High School (ሁለተኛ ደረጃ ትምህርት)'),
                    'certificate' => __('Certificate (ሰርተፊኬት)'),
                    'diploma' => __('Diploma (ዲፕሎማ)'),
                    'degree' => __('Bachelor\'s Degree (የመጀመሪያ ዲግሪ)'),
                    'masters' => __('Master\'s Degree (ማስተርስ ዲግሪ)'),
                    'phd' => __('PHD (ዶክትሬት)'),
                ]),
            TextInput::make('field_of_study')
                ->label(__('Field of Study'))
                ->maxLength(255),
            TextInput::make('institution')
                ->label(__('Educational Institution'))
                ->maxLength(255),
        ];
    }

    public static function getUniformSizesSchema(): array
    {
        return [
            TextInput::make('shirt_size')->label(__('Shirt Size')),
            TextInput::make('pant_size')->label(__('Pant Size')),
            TextInput::make('shoe_size_casual')->label(__('Shoe Size (Casual)')),
            TextInput::make('shoe_size_leather')->label(__('Shoe Size (Leather)')),
            TextInput::make('hat_size')->label(__('Hat Size')),
            TextInput::make('cloth_size')->label(__('Cloth Size')),
            TextInput::make('rain_cloth_size')->label(__('Rain Cloth Size')),
            TextInput::make('jacket_size')->label(__('Jacket Size')),
            TextInput::make('t_shirt_size')->label(__('T-Shirt Size')),
        ];
    }

    public static function getTrainingSchema(): array
    {
        return [
            TextInput::make('training_round')
                ->label(__('Training Round'))
                ->numeric(),
            DatePicker::make('last_training_date')
                ->label(__('Last Training Date')),
            Textarea::make('training_notes')
                ->label(__('Training Notes'))
                ->columnSpanFull(),
        ];
    }

    public static function getSteps(): array
    {
        return [
            Step::make(__('Personal Information'))
                ->icon('heroicon-o-user')
                ->schema(static::getPersonalInformationSchema()),

            Step::make(__('Location'))
                ->icon('heroicon-o-map-pin')
                ->schema(static::getLocationSchema())
                ->columns(2),

            Step::make(__('Employment'))
                ->icon('heroicon-o-briefcase')
                ->schema(static::getEmploymentSchema())
                ->columns(2),

            Step::make(__('Education'))
                ->icon('heroicon-o-academic-cap')
                ->schema(static::getEducationSchema())
                ->columns(2),

            Step::make(__('Uniform Sizes'))
                ->icon('heroicon-o-puzzle-piece')
                ->schema(static::getUniformSizesSchema())
                ->columns(3),

            Step::make(__('Training'))
                ->icon('heroicon-o-book-open')
                ->schema(static::getTrainingSchema())
                ->columns(2),
        ];
    }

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
                            ->schema(static::getPersonalInformationSchema()),

                        Tab::make(__('Location'))
                            ->icon('heroicon-o-map-pin')
                            ->schema(static::getLocationSchema())
                            ->columns(2),

                        Tab::make(__('Employment'))
                            ->icon('heroicon-o-briefcase')
                            ->schema(static::getEmploymentSchema())
                            ->columns(2),

                        Tab::make(__('Education'))
                            ->icon('heroicon-o-academic-cap')
                            ->schema(static::getEducationSchema())
                            ->columns(2),

                        Tab::make(__('Uniform Sizes'))
                            ->icon('heroicon-o-puzzle-piece')
                            ->schema(static::getUniformSizesSchema())
                            ->columns(3),

                        Tab::make(__('Training'))
                            ->icon('heroicon-o-book-open')
                            ->schema(static::getTrainingSchema())
                            ->columns(2),
                    ]),
            ]);
    }
}
