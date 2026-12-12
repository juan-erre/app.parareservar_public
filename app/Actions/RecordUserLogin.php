<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\DemoAccountLoginNotification;
use App\Services\SafeNotificationSender;
use App\Support\DemoAccount;
use Illuminate\Support\Facades\Log;
use Throwable;

// Guarda la fecha del último inicio de sesión sin modificar updated_at.
// Si se trata de la cuenta demo, avisa al administrador de la plataforma.
class RecordUserLogin
{
    private const REQUEST_ATTRIBUTE = self::class . '.processed_users';

    public function execute(User $user): void
    {
        $request = request();
        $processedUsers = $request->attributes->get(
            self::REQUEST_ATTRIBUTE,
            [],
        );
        $userKey = (string) $user->getAuthIdentifier();

        // El evento Login, el controlador API u otro punto de integración
        // pueden coincidir en la misma petición. Procesamos una sola vez.
        if (isset($processedUsers[$userKey])) {
            return;
        }

        $processedUsers[$userKey] = true;
        $request->attributes->set(
            self::REQUEST_ATTRIBUTE,
            $processedUsers,
        );

        $originalTimestamps = $user->timestamps;
        $user->timestamps = false;

        try {
            $user->forceFill([
                'last_login_at' => now(),
            ])->saveQuietly();
        } catch (Throwable $exception) {
            // El aviso de acceso debe intentarse incluso si falla la escritura
            // auxiliar de last_login_at.
            Log::warning('No se pudo actualizar last_login_at tras el acceso.', [
                'user_id' => $user->getKey(),
                'user_email' => $user->email,
                'exception' => $exception->getMessage(),
            ]);
        } finally {
            $user->timestamps = $originalTimestamps;
        }

        $this->notifyPlatformAdminWhenDemoAccountLogsIn($user);
    }

    private function notifyPlatformAdminWhenDemoAccountLogsIn(User $user): void
    {
        if (! DemoAccount::matches($user)) {
            return;
        }

        $request = request();
        $userName = trim(implode(' ', array_filter([
            (string) $user->first_name,
            (string) $user->last_name,
        ])));

        if ($userName === '') {
            $userName = $user->email;
        }

        $notification = new DemoAccountLoginNotification(
            userName: $userName,
            userEmail: $user->email,
            loggedInAt: now()->timezone('Europe/Madrid')->format('d/m/Y H:i:s'),
            ipAddress: $request->ip() ?: 'No disponible',
            accessType: $request->is('api/*') ? 'API' : 'Web / Filament',
            userAgent: $request->userAgent() ?: 'No disponible',
        );

        // Replica exactamente los destinatarios de PreEntityService:
        // todos los administradores de plataforma activos. No se filtra por
        // una dirección fija, porque eso podía dejar la colección vacía si
        // el correo real del administrador es distinto o se ha actualizado.
        // Al notificar al modelo User, Laravel aplica routeNotificationForMail().
        $platformAdmins = User::query()
            ->where('is_platform_admin', true)
            ->whereNull('deleted_at')
            ->get();

        if ($platformAdmins->isEmpty()) {
            Log::warning(
                'No se encontraron administradores de plataforma activos para el aviso de acceso demo.',
                [
                    'demo_user_id' => $user->getKey(),
                    'demo_user_email' => $user->email,
                ],
            );

            return;
        }

        Log::info('Se enviará el aviso de acceso demo a los administradores de plataforma.', [
            'demo_user_id' => $user->getKey(),
            'recipient_count' => $platformAdmins->count(),
            'recipient_ids' => $platformAdmins->modelKeys(),
        ]);

        app(SafeNotificationSender::class)->sendToMany(
            $platformAdmins,
            $notification,
            'demo_account_login',
            [
                'demo_user_id' => $user->getKey(),
                'demo_user_email' => $user->email,
                'ip_address' => $request->ip(),
                'access_type' => $request->is('api/*')
                    ? 'api'
                    : 'web',
            ],
        );
    }
}
