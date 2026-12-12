<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

// Notificación para reactivar una cuenta
class AccountActivationNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'api.v1.auth.account-activation.confirm',
            now()->addMinutes(60),
            [
                'user' => $notifiable->getKey(),
                'hash' => sha1($notifiable->email),
            ],
        );

        return (new MailMessage())
            ->subject('Confirma tu correo para activar tu cuenta')
            ->greeting('Hola, ' . $notifiable->first_name)
            ->line(
                'Para activar tu cuenta y a acceder a la plataforma, confirma tu dirección de correo electrónico.'
            )
            ->action('Confirmar correo electrónico', $url)
            ->line(
                'Este enlace caduca en 60 minutos. Después de confirmar tu correo, tendrás que iniciar sesión de nuevo con tu contraseña.'
            )
            ->line(
                'Si no has solicitado esta activación, puedes ignorar este mensaje.'
            );
    }
}