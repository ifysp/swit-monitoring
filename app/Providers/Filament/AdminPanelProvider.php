<?php

namespace App\Providers\Filament;

// File: app/Providers/Filament/AdminPanelProvider.php  (GANTI SELURUH ISI — versi T-18)

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\View\PanelsRenderHook;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\SecurityHeaders;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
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
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            // 2FA OPSIONAL: tiap admin bisa mengaktifkan sendiri di menu Profil (T-18)
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ])

            // ---------- Tampilan ----------
            ->brandName('SWIT Monitoring')
            ->colors([
                'primary' => Color::Teal,
                'gray'    => Color::Slate,
                'info'    => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger'  => Color::Rose,
            ])
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->spa()                       // perpindahan halaman lebih cepat
            ->databaseNotifications()     // lonceng notifikasi (dipakai untuk pengingat)

            // ---------- Urutan grup menu ----------
            ->navigationGroups([
                NavigationGroup::make('Penjualan'),
                NavigationGroup::make('Lapangan'),
                NavigationGroup::make('Keuangan'),
                NavigationGroup::make('Perangkat'),
                NavigationGroup::make('Lainnya'),
            ])

            // // Tombol ganti tema terang / gelap di sebelah pencarian (UI-01)
            // ->renderHook(
            //     PanelsRenderHook::GLOBAL_SEARCH_AFTER,
            //     fn (): string => view('filament.theme-toggle')->render(),
            // )

            // ---------- Auto-discover ----------
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])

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
                SecurityHeaders::class, // T-18: header keamanan
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}