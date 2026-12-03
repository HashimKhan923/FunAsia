<?php

namespace App\Providers\Filament;

use App\Filament\Pages\SiteSettingsPage;
use App\Filament\Widgets\EarningStats;
use App\Filament\Widgets\RevenueBySource;
use App\Filament\Widgets\WaitingForYou;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Staff admin at /admin (master plan, section 7: Filament admin).
 *
 * There is no separate admin login: staff sign in through the site's own login
 * (with 2FA and passkeys) and are sent back here. Access is limited to users with
 * a staff role; see User::canAccessPanel().
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('FunAsia Admin')
            ->brandLogo(asset('images/funasia-logo.png'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.svg'))
            ->defaultThemeMode(ThemeMode::Light)
            ->colors([
                'primary' => Color::hex('#E31E24'),
                'warning' => Color::hex('#F4B136'),
                'success' => Color::hex('#2F7D4F'),
                'gray' => Color::Stone,
            ])
            ->discoverResources(in: app_path('Modules/Listings/Filament/Resources'), for: 'App\\Modules\\Listings\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Trust/Filament/Resources'), for: 'App\\Modules\\Trust\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Businesses/Filament/Resources'), for: 'App\\Modules\\Businesses\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Community/Filament/Resources'), for: 'App\\Modules\\Community\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Legal/Filament/Resources'), for: 'App\\Modules\\Legal\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Sponsors/Filament/Resources'), for: 'App\\Modules\\Sponsors\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Billing/Filament/Resources'), for: 'App\\Modules\\Billing\\Filament\\Resources')
            ->discoverResources(in: app_path('Modules/Radio/Filament/Resources'), for: 'App\\Modules\\Radio\\Filament\\Resources')
            // Members, activity log (app level: they span every module)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->pages([
                Dashboard::class,
                SiteSettingsPage::class,
            ])
            ->widgets([
                WaitingForYou::class,
                EarningStats::class,
                RevenueBySource::class,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Posts'),
                NavigationGroup::make('Radio'),
                NavigationGroup::make('Earnings'),
                NavigationGroup::make('Directory'),
                NavigationGroup::make('People'),
                NavigationGroup::make('Settings')->collapsed(),
                NavigationGroup::make('Legal and safety')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('View site')
                    ->url(fn () => route('home'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->sort(99),
            ])
            ->databaseNotifications(false)
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
