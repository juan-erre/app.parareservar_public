<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Es el equivalente al otro middleware EnsureAc.. , pero optimizado para backend de APIs, asegurando que cualquier intento de uso por parte de usuarios bloqueados o inactivos sea rechazado con una respuesta estructurada en JSON.
class EnsureAccountIsActive
{
    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        $user = $request->user();

        // Permite continuar si optional-auth ha dejado al usuario
        // como invitado sin autenticar.
        if ($user === null) {
            return $next($request);
        }

        if ($user->status !== UserStatus::Active) {
            return response()->json([
                'message' => $user->status === UserStatus::Blocked
                    ? 'Tu cuenta ha sido suspendida. Contacta con soporte.'
                    : 'Tu cuenta está inactiva. Confirma tu correo electrónico para recuperar el acceso.',
                'reason' => $user->status === UserStatus::Blocked
                    ? 'account_blocked'
                    : 'account_inactive',
            ], 403);
        }

        return $next($request);
    }
}

/// Este middleware no cambia el estado de la cuenta ni la reactiva. Solo impide el acceso a las rutas protegidas.
