<?php

namespace App\Providers\Filament;

use App\Filament\Pelanggan\Pages\Auth\EditProfile;
use App\Filament\Pelanggan\Pages\Auth\Register;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PelangganPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('pelanggan')
            ->path('pelanggan')
            ->login()
            ->registration(Register::class)
            ->profile(EditProfile::class, isSimple: false)
            ->brandName('The Climis Barbershop')
            ->brandLogo(fn () => view('filament.brand'))
            ->homeUrl('/')
            ->topNavigation()
            ->viteTheme('resources/css/filament/pelanggan/theme.css')
            ->darkMode(true, isForced: true)
            ->font('Instrument Sans')
            ->colors([
                'primary' => Color::Amber,
                'gray' => Color::Neutral,
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): HtmlString => new HtmlString(
                Vite::fonts('oswald').'<style>:root{--climis-auth-background:url("'.asset('images/hero.jpg').'")}</style>'
            ))
            ->discoverResources(in: app_path('Filament/Pelanggan/Resources'), for: 'App\Filament\Pelanggan\Resources')
            ->discoverPages(in: app_path('Filament/Pelanggan/Pages'), for: 'App\Filament\Pelanggan\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Pelanggan/Widgets'), for: 'App\Filament\Pelanggan\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
