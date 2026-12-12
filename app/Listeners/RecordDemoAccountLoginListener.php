<?php

namespace App\Listeners;

use App\Actions\RecordUserLogin;
use App\Models\User;
use App\Support\DemoAccount;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Registra los accesos correctos a través del evento nativo de autenticación.
 * La escucha se registra explícitamente desde EntityPanelProvider.
 */
final class RecordDemoAccountLoginListener
{
    private const REQUEST_ATTRIBUTE = self::class . '.processed_logins';

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        // Puede haber más de un registro del mismo listener (por ejemplo,
        // descubrimiento automático y registro explícito). Evita procesar
        // y registrar varias veces el mismo evento dentro de la petición.
        $request = request();
        $processedLogins = $request->attributes->get(
            self::REQUEST_ATTRIBUTE,
            [],
        );
        $loginKey = $event->guard . ':' . (string) $event->user->getAuthIdentifier();

        if (isset($processedLogins[$loginKey])) {
            return;
        }

        $processedLogins[$loginKey] = true;
        $request->attributes->set(
            self::REQUEST_ATTRIBUTE,
            $processedLogins,
        );

        if (DemoAccount::matches($event->user)) {
            Log::info('Evento de autenticación recibido para la cuenta demo.', [
                'user_id' => $event->user->getKey(),
                'user_email' => $event->user->email,
                'guard' => $event->guard,
            ]);
        }

        try {
            app(RecordUserLogin::class)->execute($event->user);
        } catch (Throwable $exception) {
            // Una incidencia en el registro/aviso nunca debe invalidar el login.
            Log::error('No se pudo procesar el evento de acceso de usuario.', [
                'user_id' => $event->user->getKey(),
                'user_email' => $event->user->email,
                'guard' => $event->guard,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
