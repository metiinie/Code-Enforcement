<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

use BackedEnum;

class EmployeeProfilePage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';
    protected static ?int $navigationSort = -1;

    public static function getNavigationGroup(): ?string
    {
        return __('Human Resources');
    }

    public static function getNavigationLabel(): string
    {
        return __('My Profile');
    }

    protected string $view = 'filament.pages.employee-profile';

    public ?Employee $employee = null;

    public function mount(): void
    {
        $user = auth()->user();
        $this->employee = Employee::where('user_id', $user?->id)->first();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->employee
            ? ($this->employee->full_name_am ?: $this->employee->full_name_en)
            : __('My Profile');
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::FiveExtraLarge;
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('super_admin')) {
            return true;
        }
        return cache()->remember('user_has_employee_' . $user->id, 300, function () use ($user) {
            return Employee::where('user_id', $user->id)->exists();
        });
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('super_admin')) {
            return true;
        }
        return cache()->remember('user_has_employee_' . $user->id, 300, function () use ($user) {
            return Employee::where('user_id', $user->id)->exists();
        });
    }

    public function profileInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->employee)
            ->schema([
                Tabs::make(__('My Profile'))
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('Personal Information'))
                            ->icon('heroicon-o-user')
                            ->schema([
                                Section::make(__('Photo'))
                                    ->schema([
                                        ImageEntry::make('photo')
                                            ->label(__('Employee Photo'))
                                            ->disk('public')
                                            ->circular()
                                            ->height(120),
                                    ]),

                                Section::make(__('Name Details'))
                                    ->schema([
                                        TextEntry::make('first_name_am')->label(__('First Name (Amharic)')),
                                        TextEntry::make('last_name_am')->label(__('Last Name (Amharic)')),
                                        TextEntry::make('first_name_en')->label(__('First Name (English)')),
                                        TextEntry::make('last_name_en')->label(__('Last Name (English)')),
                                    ])
                                    ->columns(2),
                                Section::make(__('Basic & Contact'))
                                    ->schema([
                                        TextEntry::make('gender')->label(__('Gender')),
                                        TextEntry::make('age')->label(__('Age')),
                                        TextEntry::make('birth_date')->label(__('Birth Date'))->date(),
                                        TextEntry::make('birthplace')->label(__('Birthplace')),
                                        TextEntry::make('email')->label(__('Email')),
                                        TextEntry::make('phone')->label(__('Phone')),
                                        TextEntry::make('emergency_contact')->label(__('Emergency Contact')),
                                    ])
                                    ->columns(2),
                                Section::make(__('Identification'))
                                    ->schema([
                                        TextEntry::make('national_id')->label(__('National ID')),
                                        TextEntry::make('ethio_coder')->label(__('Ethio Coder ID')),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make(__('Location'))
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                TextEntry::make('location_type')
                                    ->label(__('Office Type'))
                                    ->formatStateUsing(fn (?string $state): string => $state === 'head_office' ? __('Head Office') : __('Sub City / Woreda Office')),
                                TextEntry::make('subCity.name_am')->label(__('Sub City')),
                                TextEntry::make('woreda.name_am')->label(__('Woreda')),
                                TextEntry::make('kebele')->label(__('Kebele')),
                                TextEntry::make('house_number')->label(__('House Number')),
                            ])
                            ->columns(2),
                        Tab::make(__('Employment'))
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                TextEntry::make('employee_id')->label(__('Paramilitary ID')),
                                TextEntry::make('position')->label(__('Position')),
                                TextEntry::make('job_level')->label(__('Level (የስራ መደቡ ደረጃ)')),
                                TextEntry::make('rank')->label(__('Rank'))->badge(),
                                TextEntry::make('employee_type')
                                    ->label(__('Employee Type'))
                                    ->formatStateUsing(fn ($state) => match ($state) {
                                        'para_military_officer' => __('Para Military Officer'),
                                        'civil_employee' => __('Civil Employee'),
                                        'district_para_military' => __('District Para Military'),
                                        default => $state,
                                    }),
                                TextEntry::make('salary')->label(__('Salary'))->money('ETB'),
                                TextEntry::make('hire_date')->label(__('Hire Date'))->date(),
                                TextEntry::make('status')
                                    ->label(__('Status'))
                                    ->badge()
                                    ->formatStateUsing(fn ($state) => match ($state) {
                                        'active' => __('Active'),
                                        'suspended' => __('Suspended'),
                                        'on_leave' => __('On Leave'),
                                        'terminated' => __('Terminated'),
                                        default => $state,
                                    })
                                    ->color(fn ($state) => match ($state) {
                                        'active' => 'success',
                                        'suspended' => 'danger',
                                        'on_leave' => 'warning',
                                        default => 'gray',
                                    }),
                            ])
                            ->columns(2),
                        Tab::make(__('Education & Training'))
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                Section::make(__('Education'))
                                    ->schema([
                                        TextEntry::make('education_level')
                                            ->label(__('Education Level'))
                                            ->formatStateUsing(fn ($state) => match ($state) {
                                                'below_12' => __('Below Grade 12'),
                                                'complete_12' => __('Completed Grade 12'),
                                                'certificate' => __('Certificate'),
                                                'diploma' => __('Diploma'),
                                                'degree' => __('Bachelor Degree'),
                                                'masters' => __('Master\'s Degree'),
                                                'phd' => __('PhD'),
                                                default => $state,
                                            }),
                                        TextEntry::make('field_of_study')->label(__('Field of Study')),
                                        TextEntry::make('institution')->label(__('Institution')),
                                    ])
                                    ->columns(2),
                                Section::make(__('Training'))
                                    ->schema([
                                        TextEntry::make('training_round')->label(__('Training Round')),
                                        TextEntry::make('last_training_date')->label(__('Last Training Date'))->date(),
                                        TextEntry::make('training_notes')->label(__('Training Notes'))->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                        Tab::make(__('Uniform Sizes'))
                            ->icon('heroicon-o-puzzle-piece')
                            ->schema([
                                TextEntry::make('shirt_size')->label(__('Shirt Size')),
                                TextEntry::make('pant_size')->label(__('Pant Size')),
                                TextEntry::make('shoe_size_casual')->label(__('Shoe Size (Casual)')),
                                TextEntry::make('shoe_size_leather')->label(__('Shoe Size (Leather)')),
                                TextEntry::make('hat_size')->label(__('Hat Size')),
                                TextEntry::make('cloth_size')->label(__('Cloth Size')),
                                TextEntry::make('rain_cloth_size')->label(__('Rain Cloth Size')),
                                TextEntry::make('jacket_size')->label(__('Jacket Size')),
                                TextEntry::make('t_shirt_size')->label(__('T-Shirt Size')),
                            ])
                            ->columns(3),
                    ]),
            ]);
    }
}
