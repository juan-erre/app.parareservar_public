<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Es ideal para endpoints o rutas públicas que cambian su comportamiento si el usuario ha iniciado sesión (por ejemplo, ver la lista de productos de una tienda, pero mostrando el precio con descuento personalizado si el usuario está logueado). Si alguien envía un token malo, lo frena con un 401, pero si no envía nada, le deja pasar como invitado.
class OptionalSanctumAuthentication
{
    public function __construct(
        private readonly AuthManager $auth,
    ) {
    }

    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        $this->auth->shouldUse('sanctum');

        $user = $this->auth
            ->guard('sanctum')
            ->user();

        if (
            $request->hasHeader('Authorization')
            && $user === null
        ) {
            abort(401, 'Unauthenticated.');
        }

        $request->setUserResolver(
            fn () => $user
        );

        return $next($request);
    }
}