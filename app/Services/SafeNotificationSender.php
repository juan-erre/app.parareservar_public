<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envía notificaciones sin permitir que un fallo del canal interrumpa
 * la operación de negocio que ha originado el aviso.
 */
final class SafeNotificationSender
{
    public function sendTo(
        object $notifiable,
        object $notification,
        string $context,
        array $contextData = [],
    ): void {
        try {
            $notifiable->notify($notification);
        } catch (Throwable $exception) {
            $this->logFailure(
                $exception,
                $notification,
                $context,
                $contextData,
                $notifiable,
            );
        }
    }

    /**
     * Envía individualmente para que el fallo con un destinatario no
     * impida intentar el envío a los siguientes.
     *
     * @param iterable<object> $notifiables
     */
    public function sendToMany(
        iterable $notifiables,
        object $notification,
        string $context,
        array $contextData = [],
    ): void {
        try {
            foreach ($notifiables as $notifiable) {
                $recipientContext = $contextData;

                if (method_exists($notifiable, 'getKey')) {
                    $recipientContext['recipient_id'] = $notifiable->getKey();
                }

                $this->sendTo(
                    $notifiable,
                    $notification,
                    $context,
                    $recipientContext,
                );
            }
        } catch (Throwable $exception) {
            $this->logFailure(
                $exception,
                $notification,
                $context,
                $contextData,
            );
        }
    }

    private function logFailure(
        Throwable $exception,
        object $notification,
        string $context,
        array $contextData,
        ?object $notifiable = null,
    ): void {
        $recipientId = $notifiable !== null
            && method_exists($notifiable, 'getKey')
                ? $notifiable->getKey()
                : null;

        try {
            Log::error(
                'No se pudo enviar una notificación; la operación principal continúa.',
                array_merge([
                    'context' => $context,
                    'notification' => $notification::class,
                    'recipient_type' => $notifiable !== null
                        ? get_debug_type($notifiable)
                        : null,
                    'recipient_id' => $recipientId,
                    'exception' => $exception->getMessage(),
                ], $contextData),
            );
        } catch (Throwable) {
            // Un fallo del sistema de logs tampoco debe propagar el error de correo.
        }
    }
}
