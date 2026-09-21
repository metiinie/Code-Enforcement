<?php

namespace App\Providers;

use App\Models\ShiftSwap;
use App\Observers\ShiftSwapObserver;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Force hard browser redirects after login/logout (bypass Livewire SPA delay)
        $this->app->bind(
            \Filament\Auth\Http\Responses\Contracts\LoginResponse::class,
            \App\Http\Responses\LoginResponse::class
        );
        $this->app->bind(
            \Filament\Auth\Http\Responses\Contracts\LogoutResponse::class,
            \App\Http\Responses\LogoutResponse::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        config(['livewire.navigate.progress_bar_color' => '#f59e0b']);

        DatePicker::macro('ethiopic', function (): static {
            return $this;
        });

        DateTimePicker::macro('ethiopic', function (): static {
            return $this;
        });

        // Patched grid: empty cells use weekday of Ethiopian day 1 (30-day months). Overrides package asset after composer updates.
        FilamentAsset::register([
            AlpineComponent::make('filament-ethiopic-calendar', resource_path('js/filament-ethiopic-calendar.js')),
        ], 'agelgil/filament-ethiopic-calendar');

        View::prependNamespace(
            'filament-ethiopic-calendar',
            resource_path('views/vendor/filament-ethiopic-calendar')
        );

        ShiftSwap::observe(ShiftSwapObserver::class);
        \App\Models\Complaint::observe(\App\Observers\ComplaintObserver::class);
        \App\Models\Tip::observe(\App\Observers\TipObserver::class);
        \App\Models\AwarenessEngagement::observe(\App\Observers\AwarenessEngagementObserver::class);
        \App\Models\VolunteerTip::observe(\App\Observers\VolunteerTipObserver::class);

        \Illuminate\Support\Facades\Event::listen(
            \App\Domain\Complaints\Events\ComplaintStatusUpdated::class,
            \App\Domain\Complaints\Listeners\SendComplaintStatusNotification::class
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Domain\Complaints\Events\ComplaintAssigned::class,
            \App\Domain\Complaints\Listeners\SendComplaintStatusNotification::class
        );
        \Illuminate\Support\Facades\Event::listen(
            \App\Domain\Tips\Events\TipStatusUpdated::class,
            \App\Domain\Tips\Listeners\SendTipStatusNotification::class
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): string => new HtmlString('
                <style>
                    /* Expand the outermost containers */
                    .fi-main-ctn, .fi-page, .fi-main {
                        max-width: none !important;
                        width: 100% !important;
                    }
                    /* Ensure tabs and other large components use all space */
                    .fi-tabs {
                        width: 100% !important;
                    }
                    .fi-main-sidebar {
                        min-height: 0;
                    }
                    .fi-main-sidebar .fi-sidebar-nav {
                        min-height: 0;
                    }
                </style>
            '),
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn(): string => view('filament.partials.language-switcher')->render(),
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
            fn(): string => new HtmlString(
                '<div class="mb-4 flex justify-center">' . view('filament.partials.language-switcher')->render() . '</div>'
            ),
        );
    }
}
