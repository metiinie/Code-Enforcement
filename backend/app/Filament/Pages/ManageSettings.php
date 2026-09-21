<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\Filament\PanelAccess;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Filament\Forms;
use Filament\Schemas;
use UnitEnum;
use BackedEnum;

class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('Site Settings');
    }

    public function getTitle(): \Illuminate\Contracts\Support\Htmlable|string
    {
        return __('Site Settings');
    }

    protected string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return PanelAccess::isAdmin();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    public function fillForm(): void
    {
        $settings = cache()->remember('site_settings_map', 300, function () {
            return SiteSetting::pluck('value', 'key')->toArray();
        });

        // Handle JSON fields
        if (isset($settings['stats']) && is_string($settings['stats'])) {
            $settings['stats'] = json_decode($settings['stats'], true);
        }
        if (isset($settings['working_hours']) && is_string($settings['working_hours'])) {
            $settings['working_hours'] = json_decode($settings['working_hours'], true);
        }
        if (isset($settings['faqs']) && is_string($settings['faqs'])) {
            $settings['faqs'] = json_decode($settings['faqs'], true);
        }

        // Handle Tags fields
        if (isset($settings['meta_keywords']) && is_string($settings['meta_keywords'])) {
            $settings['meta_keywords'] = explode(',', $settings['meta_keywords']);
        }

        $this->form->fill($settings);
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Schemas\Components\Tabs::make(__('Site Settings'))
                    ->tabs([
                        // TAB 1: GENERAL
                        Schemas\Components\Tabs\Tab::make(__('General'))
                            ->icon('heroicon-o-building-office')
                            ->schema([
                                Schemas\Components\Section::make(__('Organization Information'))
                                    ->schema([
                                        Forms\Components\TextInput::make('organization_name_am')->label(__('Organization Name (Amharic)'))->required(),
                                        Forms\Components\TextInput::make('organization_name_en')->label(__('Organization Name (English)')),
                                        Forms\Components\TextInput::make('tagline_am')->label(__('Tagline (Amharic)')),
                                        Forms\Components\TextInput::make('tagline_en')->label(__('Tagline (English)')),
                                        Schemas\Components\Grid::make(2)->schema([
                                            Forms\Components\TextInput::make('footer_text_am')->label(__('Footer Text (Amharic)')),
                                            Forms\Components\TextInput::make('footer_text_en')->label(__('Footer Text (English)')),
                                        ]),
                                        Forms\Components\TextInput::make('copyright_text')->label(__('Copyright Text')),
                                    ])->columns(2),

                                Schemas\Components\Section::make(__('Logos & Branding'))
                                    ->schema([
                                        Schemas\Components\Grid::make(2)->schema([
                                            Forms\Components\FileUpload::make('logo_light')->label(__('Logo (Light Background)'))->image()->disk('public')->directory('site/logo'),
                                            Forms\Components\FileUpload::make('logo_dark')->label(__('Logo (Dark Background)'))->image()->disk('public')->directory('site/logo'),
                                            Forms\Components\FileUpload::make('favicon')->label(__('Favicon'))->image()->disk('public')->directory('site/favicon'),
                                            Forms\Components\FileUpload::make('og_image')->label(__('Open Graph Image'))->image()->disk('public')->directory('site/og'),
                                        ]),
                                    ]),
                            ]),

                        // TAB 2: CONTACT
                        Schemas\Components\Tabs\Tab::make(__('Contact'))
                            ->icon('heroicon-o-phone')
                            ->schema([
                                Schemas\Components\Section::make(__('Contact Details'))
                                    ->schema([
                                        Schemas\Components\Grid::make(2)->schema([
                                            Forms\Components\TextInput::make('phone_primary')->label(__('Primary Phone')),
                                            Forms\Components\TextInput::make('phone_secondary')->label(__('Secondary Phone')),
                                            Forms\Components\TextInput::make('email_primary')->label(__('Primary Email'))->email(),
                                            Forms\Components\TextInput::make('email_secondary')->label(__('Secondary Email'))->email(),
                                        ]),
                                        Forms\Components\Textarea::make('address_am')->label(__('Address (Amharic)'))->rows(3),
                                        Forms\Components\Textarea::make('address_en')->label(__('Address (English)'))->rows(3),
                                    ]),
                                Schemas\Components\Section::make(__('Working Hours'))
                                    ->schema([
                                        Forms\Components\Repeater::make('working_hours')
                                            ->schema([
                                                Forms\Components\TextInput::make('days_am')->required(),
                                                Forms\Components\TextInput::make('days_en')->required(),
                                                Forms\Components\TextInput::make('hours')->required(),
                                            ])->columns(3),
                                    ]),
                            ]),

                        // TAB 3: APPEARANCE
                        Schemas\Components\Tabs\Tab::make(__('Appearance'))
                            ->icon('heroicon-o-paint-brush')
                            ->schema([
                                Schemas\Components\Section::make(__('Brand Colors'))
                                    ->schema([
                                        Schemas\Components\Grid::make(3)->schema([
                                            Forms\Components\ColorPicker::make('primary_color'),
                                            Forms\Components\ColorPicker::make('secondary_color'),
                                            Forms\Components\ColorPicker::make('accent_color'),
                                        ]),
                                    ]),
                            ]),

                        // TAB 4: HERO
                        Schemas\Components\Tabs\Tab::make(__('Hero'))
                            ->icon('heroicon-o-megaphone')
                            ->schema([
                                Schemas\Components\Section::make(__('Hero Content'))
                                    ->schema([
                                        Schemas\Components\Grid::make(2)->schema([
                                            Forms\Components\TextInput::make('hero_title_am')->label(__('Hero Title (Amharic)')),
                                            Forms\Components\TextInput::make('hero_title_en')->label(__('Hero Title (English)')),
                                            Forms\Components\TextInput::make('hero_subtitle_am')->label(__('Hero Subtitle (Amharic)')),
                                            Forms\Components\TextInput::make('hero_subtitle_en')->label(__('Hero Subtitle (English)')),
                                        ]),
                                        Forms\Components\Textarea::make('hero_description_en')->label(__('Hero Description (English)'))->rows(3),
                                        Forms\Components\TextInput::make('hero_tagline_am')->label(__('Hero Tagline (Amharic)')),
                                    ]),
                                Schemas\Components\Section::make(__('Statistics'))
                                    ->schema([
                                        Forms\Components\Repeater::make('stats')
                                            ->schema([
                                                Forms\Components\TextInput::make('label_am')->required(),
                                                Forms\Components\TextInput::make('label_en')->required(),
                                                Forms\Components\TextInput::make('value')->required(),
                                            ])->columns(3),
                                    ]),
                            ]),

                        // TAB 5: SEO
                        Schemas\Components\Tabs\Tab::make(__('SEO'))
                            ->icon('heroicon-o-globe-alt')
                            ->schema([
                                Schemas\Components\Section::make(__('Search Engine Optimization'))
                                    ->schema([
                                        Forms\Components\TextInput::make('site_title')->label(__('Site Title')),
                                        Forms\Components\Textarea::make('meta_description')->label(__('Meta Description'))->rows(3),
                                        Forms\Components\TagsInput::make('meta_keywords')->label(__('Meta Keywords')),
                                    ]),
                            ]),

                        // TAB 6: FEATURES
                        Schemas\Components\Tabs\Tab::make(__('Features'))
                            ->icon('heroicon-o-adjustments-horizontal')
                            ->schema([
                                Schemas\Components\Section::make(__('Module Toggles'))
                                    ->schema([
                                        Forms\Components\Toggle::make('enable_complaints'),
                                        Forms\Components\Toggle::make('enable_tips'),
                                        Forms\Components\Toggle::make('maintenance_mode'),
                                    ])->columns(3),
                            ]),

                        // TAB 7: FAQs
                        Schemas\Components\Tabs\Tab::make(__('FAQs'))
                            ->icon('heroicon-o-question-mark-circle')
                            ->schema([
                                Schemas\Components\Section::make(__('Frequently Asked Questions'))
                                    ->schema([
                                        Forms\Components\Repeater::make('faqs')
                                            ->schema([
                                                Forms\Components\TextInput::make('question_am')->label(__('Question (Amharic)'))->required(),
                                                Forms\Components\TextInput::make('question_en')->label(__('Question (English)'))->required(),
                                                Forms\Components\Textarea::make('answer_am')->label(__('Answer (Amharic)'))->required()->rows(3),
                                                Forms\Components\Textarea::make('answer_en')->label(__('Answer (English)'))->required()->rows(3),
                                            ])->columns(2)->itemLabel(fn(array $state): ?string => $state['question_en'] ?? null),
                                    ]),
                            ]),
                    ])->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();

            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    if ($key === 'meta_keywords') {
                        $value = implode(',', $value);
                    } else {
                        $value = json_encode($value);
                    }
                }

                SiteSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $value]
                );
            }

            cache()->forget('site_settings_map');

            Notification::make()
                ->title(__('Settings saved successfully!'))
                ->success()
                ->send();

        } catch (Halt $exception) {
            return;
        }
    }
}
