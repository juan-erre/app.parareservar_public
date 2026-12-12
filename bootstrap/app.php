<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Http\Request;
use App\Http\Middleware\OptionalSanctumAuthentication;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureActiveAccountForFilament;
use App\Http\Middleware\PreventPlatformAdminApiManagement;

//Es el centro de control del pipeline HTTP de la aplicación. Orquesta cómo viajan las peticiones, garantiza que la autenticación y el contexto multi-tenant se resuelvan en el orden estricto necesario, y estandariza las respuestas de error para mantener una API limpia y predecible.
return Application::configure(basePath: dirname(__DIR__))

    // Mapeo de Rutas ()
    ->withRouting(                                                  // Este código le indica a Laravel el "mapa" de tu aplicación: dónde están las rutas para la web, dónde las de la API, dónde los comandos de consola y activa un endpoint rápido de comprobación (/up) para verificar que todo marcha bien en el servidor.
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    // Configuración de Middleware
    /// Añadido: Laravel 13 permite precisamente añadir middleware a la lista de prioridad mediante appendToPriorityList, y la lista de prioridad oficial sitúa SubstituteBindings y la autenticación antes de middleware posteriores.
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->redirectGuestsTo(
            fn (Request $request): string => match (true) {
                $request->is('plataforma') || $request->is('plataforma/*') => route('filament.platform.auth.login'),
                $request->is('entidad') || $request->is('entidad/*') => route('filament.entity.auth.login'),
                default => url('/plataforma/login'),
            },
        );

        $middleware->alias([
            'tenant' => SetTenantContext::class,        // Crea un acceso directo o alias con la palabra 'tenant' para la clase SetTenantContext.
            'optional-auth' => OptionalSanctumAuthentication::class,
            'account.active' => EnsureAccountIsActive::class,
            'prevent.platform.admin.api.management' => PreventPlatformAdminApiManagement::class,
        ]);

        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: OptionalSanctumAuthentication::class,
        );

        $middleware->appendToPriorityList(      // Asegúra de que este filtro "tenant" se ejecute siempre después de que el sistema haya identificado quién hace la petición (AuthenticatesRequests) y cuáles son los parámetros de la URL (SubstituteBindings)".
            after: [
                SubstituteBindings::class,
                AuthenticatesRequests::class,
            ],
            append: SetTenantContext::class,
        );

        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            EnsureActiveAccountForFilament::class,
        );
    })

    // Gestión de Excepciones
    /// Modificado ligeramente del original
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) =>
                $request->is('api/*') || $request->expectsJson(),   // Este código le dice a Laravel que trate los errores como una API siempre que la petición provenga de una ruta que empiece por api/ o cuando el cliente pida explícitamente JSON. evitando que devuelva páginas HTML de error y devolviendo estructuras JSON limpias (como códigos de estado 404, 500, etc., con mensajes de error estructurados).
        );
    })
    
    ->create();


    
