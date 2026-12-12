<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventPlatformAdminApiManagement         // Middleware para impedir a un platfor_admin a traves de rutas API la gestion de entidades (para limitar operaciones sobre el propio platform_admin u otros usuarios ya esta aplicado al detalle en servicios... o directamente no existen rutas para la gestion de usuarios que no sean el propio usuario)
{
    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        abort_if(
            $request->user()?->is_platform_admin === true,
            403,
            'Los administradores de plataforma no pueden utilizar estas operaciones de la API.',
        );

        return $next($request);
    }
}