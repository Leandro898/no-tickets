<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\CustomLogout;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Assets\Css;
use App\Filament\Resources\EventoResource;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;
use App\Filament\Pages\ScannerInterface;
use App\Filament\Pages\OauthConnectPage;
use App\Filament\Pages\ScanQrPage;
use Illuminate\Support\ServiceProvider;
use Filament\Facades\Filament;
use App\Filament\Pages\PruebaPanel;
use App\Filament\Pages\TicketScanner;
use App\Filament\Widgets\CustomAccountWidget; // Importamos el nuevo widget

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->darkMode(false)
            ->login()
            ->colors([
                'primary' => Color::Violet,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                OauthConnectPage::class,
                TicketScanner::class,
                CustomLogout::class, // Aquí registramos la página de logout personalizada
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                \App\Filament\Widgets\FloatingMenu::class,
                CustomAccountWidget::class, // Aquí usamos nuestro widget personalizado
                \Filament\Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                \Spatie\Permission\Middleware\RoleMiddleware::class . ':admin|productor',
            ])
            ->viteTheme('resources/css/filament/admin/filament.css')
            ->brandName('Tickets Pro')
            ->favicon('/favicon/tickets-pro.png');
    }

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            'panels::body.end',
            fn() => view('components.floating-menu')
        );

        FilamentView::registerRenderHook(
            'panels::topbar.start',
            fn() => view('components.logo-mobile')
        );

        FilamentView::registerRenderHook(
            'panels::page.end',
            fn() => view('components.scroll-spacer')
        );
    }
}
