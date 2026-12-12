<?php

namespace App\Filament\Auth;

use App\Http\Middleware\SetFilamentEntityContext;
use App\Services\AccessibleEntityService;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

// personaliza a qué página se redirige al usuario después de iniciar sesión en Filament, dependiendo del panel en el que haya iniciado sesión (Platform o tenant)
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $panelId = Filament::getCurrentOrDefaultPanel()?->getId();

        if ($panelId === 'platform') {
            return redirect()->route(
                'filament.platform.pages.dashboard',
            );
        }

        abort_unless($panelId === 'entity', 403);

        $user = $request->user();

        abort_if($user === null, 403);

        $entities = app(AccessibleEntityService::class)
            ->queryFor($user)
            ->get();

        abort_if($entities->isEmpty(), 403);

        if ($entities->count() === 1) {
            return redirect()->route(
                'filament.entity.pages.dashboard',
            );
        }

        // Solo limpiar la selección anterior si la petición tiene sesión.
        if ($request->hasSession()) {
            $request->session()->forget(
                SetFilamentEntityContext::SESSION_KEY,
            );
        }

        return redirect()->route(
            'filament.entity.pages.select-entity',
        );
    }
}