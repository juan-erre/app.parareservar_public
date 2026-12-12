<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccountForFilament
{
    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $user->refresh();

        if ($user->status === UserStatus::Active) {
            return $next($request);
        }

        $status = $user->status;

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $message = $status === UserStatus::Blocked
            ? 'Tu cuenta ha sido suspendida. Contacta con soporte.'
            : 'Tu cuenta está inactiva. Confirma tu correo electrónico para recuperar el acceso.';

        $loginUrl = $request->is('entidad') || $request->is('entidad/*')
            ? '/entidad/login'
            : '/plataforma/login';

        return redirect()
            ->to($loginUrl)
            ->withErrors([
                'email' => $message,
            ]);
    }
}
