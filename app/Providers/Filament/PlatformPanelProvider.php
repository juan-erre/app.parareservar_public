<?php

namespace App\Providers\Filament;

use App\Filament\Platform\Pages\Dashboard;
use App\Filament\Platform\Pages\Profile;
use App\Http\Middleware\EnsureActiveAccountForFilament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Configuración maestra del panel de administración central de Filament.
class PlatformPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('platform')
            ->path('plataforma')
            ->favicon(Storage::url('imagenes/favicon/favicon.ico'))
            ->viteTheme('resources/css/filament/platform/theme.css')
            ->login()

            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): View => view(
                    'filament.components.current-context',
                    [
                        'contextName' => 'Plataforma',
                    ],
                ),
            )

            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label('Perfil')
                    ->icon('heroicon-o-user-circle')
                    ->url(
                        fn (): string => Profile::getUrl(),
                    ),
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
                EnsureActiveAccountForFilament::class,
            ], isPersistent: true)

            ->authMiddleware([
                Authenticate::class,
            ])

            ->discoverResources(
                in: app_path('Filament/Platform/Resources'),
                for: 'App\\Filament\\Platform\\Resources',
            )

            ->discoverPages(
                in: app_path('Filament/Platform/Pages'),
                for: 'App\\Filament\\Platform\\Pages',
            )

            ->pages([
                Dashboard::class,
            ]);
    }
}
