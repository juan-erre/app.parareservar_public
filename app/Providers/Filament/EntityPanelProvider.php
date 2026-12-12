<?php

namespace App\Providers\Filament;

use App\Listeners\RecordDemoAccountLoginListener;
use App\Filament\Entity\Pages\Profile;
use App\Http\Middleware\EnsureActiveAccountForFilament;
use App\Http\Middleware\SetFilamentEntityContext;
use App\Tenancy\TenantContext;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Login as AuthLogin;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class EntityPanelProvider extends PanelProvider
{
    /**
     * Registra explícitamente el listener para cualquier login satisfactorio.
     * No depende del descubrimiento automático de eventos ni de una página
     * de login personalizada de Filament.
     */
    public function boot(): void
    {
        Event::listen(
            AuthLogin::class,
            RecordDemoAccountLoginListener::class,
        );
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('entity')
            ->path('entidad')
            ->globalSearch(false)
            ->favicon(Storage::url('imagenes/favicon/favicon.ico'))
            ->viteTheme('resources/css/filament/entity/theme.css')
            ->login()

            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): View => view(
                    'filament.components.current-context',
                    [
                        'contextName' => request()->routeIs(
                            'filament.entity.pages.select-entity',
                        )
                            ? 'Selecciona una entidad'
                            : app(TenantContext::class)->entity()->name,
                    ],
                ),
            )

            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label('Perfil')
                    ->icon('heroicon-o-user-circle')
                    ->url(
                        fn (): string => Profile::getUrl(panel: 'entity'),
                    )
                    ->visible(
                        fn (): bool => auth()->check()
                            && ! auth()->user()->is_platform_admin,
                    ),
            ])

            ->discoverResources(
                in: app_path('Filament/Entity/Resources'),
                for: 'App\\Filament\\Entity\\Resources',
            )

            ->discoverPages(
                in: app_path('Filament/Entity/Pages'),
                for: 'App\\Filament\\Entity\\Pages',
            )

            ->pages([
                \App\Filament\Entity\Pages\Dashboard::class,
                \App\Filament\Entity\Pages\SelectEntity::class,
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
                SetFilamentEntityContext::class,
            ], isPersistent: true)

            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
