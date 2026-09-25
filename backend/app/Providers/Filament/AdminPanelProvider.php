<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\EagerLoadUserRelations;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use App\Filament\Widgets\AwarenessStatsOverview;
use App\Filament\Widgets\LatestEngagementsWidget;
use App\Filament\Widgets\OfficerActionSummaryWidget;
use App\Filament\Widgets\ViolationHeatmapWidget;
use App\Filament\Widgets\EngagementByTypeChart;
use App\Filament\Widgets\AssetManagementOverviewWidget;
use App\Widgets\CaseManagementWidget;

use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(\App\Filament\Pages\Auth\Login::class)
            // Performance: skip Echo/realtime wiring when not using Pusher/Laravel Echo
            ->broadcasting(false)
            // Avoids indexing every searchable resource on each request (major CPU win)
            ->globalSearch(false)
            // Notification bell icon in top bar with database-backed notifications
            ->databaseNotifications()
            ->databaseNotificationsPolling(null)
            // Fast client-side SPA navigation without hover prefetch congestion
            ->spa(condition: true, hasPrefetching: false)
            ->defaultAvatarProvider(\App\Support\Avatar\LocalSvgAvatarProvider::class)
            ->font('Inter', provider: \Filament\FontProviders\LocalFontProvider::class)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->brandName(__('Addis Ababa Code Enforcement'))
            ->brandLogo(fn () => view('filament.logo'))
            ->favicon(asset('logo.svg'))
            ->maxContentWidth(\Filament\Support\Enums\Width::Full)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
                \App\Intelligence\AwarenessLogAnalytic::class,
            ])
            ->widgets([
                AccountWidget::class,
                AwarenessStatsOverview::class,
                CaseManagementWidget::class,
                OfficerActionSummaryWidget::class,
                AssetManagementOverviewWidget::class,
                ViolationHeatmapWidget::class,
                EngagementByTypeChart::class,
                LatestEngagementsWidget::class,
            ])
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Case Management')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Penalty & Action')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Illegal Asset Management')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Awareness Management')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Shift Management')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Human Resources')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Reports')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('User Management')),
                \Filament\Navigation\NavigationGroup::make()
                    ->label(fn() => __('Administration')),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                \App\Http\Middleware\SetLocale::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EagerLoadUserRelations::class,
            ])
            ->renderHook(
                \Filament\View\PanelsRenderHook::HEAD_END,
                function (): string {
                    $html = '
                    <link rel="manifest" href="/manifest.json" data-navigate-track>
                    <meta name="theme-color" content="#3b82f6" data-navigate-track>
                    <meta name="mobile-web-app-capable" content="yes" data-navigate-track>
                    <meta name="apple-mobile-web-app-capable" content="yes" data-navigate-track>
                    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" data-navigate-track>
                    <meta name="apple-mobile-web-app-title" content="ዴንብ" data-navigate-track>';

                    // Only apply CSS overrides if we are NOT on the login page
                    if (!request()->routeIs('filament.admin.auth.login')) {
                        $version = cache()->remember('filament_css_version', 3600, function () {
                            return file_exists(public_path('filament.css')) ? filemtime(public_path('filament.css')) : '1.0';
                        });
                        $html .= '
                        <link rel="stylesheet" href="/filament.css?v=' . $version . '" data-navigate-track>
                        <style data-navigate-track>
                            #livewire-navigation-progress-bar,
                            .livewire-progress-bar {
                                position: fixed !important;
                                top: 0 !important;
                                left: 0 !important;
                                width: 100% !important;
                                height: 3.5px !important;
                                background: linear-gradient(90deg, #f59e0b, #fbbf24, #f59e0b) !important;
                                box-shadow: 0 0 10px rgba(245, 158, 11, 0.9), 0 0 4px rgba(251, 191, 36, 1) !important;
                                z-index: 999999 !important;
                            }
                            .fi-sidebar-item-navigating {
                                opacity: 0.6 !important;
                                transform: scale(0.985) !important;
                                transition: all 0.08s ease !important;
                            }
                            /* Hide the sign out button in the Welcome card widget */
                            .fi-account-widget form[action*="logout"] {
                                display: none !important;
                            }
                            /* Topbar logo styles */
                            .fi-logo-text { color: #1e293b; }
                            .fi-topbar .fi-logo-text,
                            .dark .fi-logo-text { color: #ffffff; }
                        </style>
                        <script data-navigate-once>
                            document.addEventListener("livewire:navigate", () => {
                                if (document.activeElement) {
                                    const item = document.activeElement.closest(".fi-sidebar-item");
                                    if (item) item.classList.add("fi-sidebar-item-navigating");
                                }
                            });
                            document.addEventListener("livewire:navigated", () => {
                                document.querySelectorAll(".fi-sidebar-item-navigating").forEach(el => el.classList.remove("fi-sidebar-item-navigating"));

                                /* ── Fix sidebar active state after SPA navigation ── */
                                const currentPath = window.location.pathname.replace(/\/+$/, "");
                                const items = document.querySelectorAll(".fi-sidebar-item");
                                let bestMatch = null;
                                let bestLen = 0;

                                items.forEach(item => {
                                    item.classList.remove("fi-active");
                                    const link = item.querySelector("a.fi-sidebar-item-btn");
                                    if (!link) return;
                                    try {
                                        const href = new URL(link.href, window.location.origin).pathname.replace(/\/+$/, "");
                                        if (currentPath === href || currentPath.startsWith(href + "/")) {
                                            if (href.length > bestLen) {
                                                bestLen = href.length;
                                                bestMatch = item;
                                            }
                                        }
                                    } catch(e) {}
                                });

                                if (bestMatch) {
                                    bestMatch.classList.add("fi-active");
                                    /* Also open the parent group if collapsed */
                                    const group = bestMatch.closest(".fi-sidebar-group");
                                    if (group && window.Alpine) {
                                        try {
                                            const data = Alpine.$data(group);
                                            if (data && typeof data.isCollapsed !== "undefined") {
                                                data.isCollapsed = false;
                                            }
                                        } catch (e) {}
                                    }
                                }
                            });
                        </script>';
                    }

                    return $html;
                }
            )
            ->renderHook(
                \Filament\View\PanelsRenderHook::BODY_END,
                function (): string {
                    return view('filament.logout-modal')->render();
                }
            );
    }
}
