<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DemoAccountLoginNotification extends Notification
{
    public function __construct(
        private readonly string $userName,
        private readonly string $userEmail,
        private readonly string $loggedInAt,
        private readonly string $ipAddress,
        private readonly string $accessType,
        private readonly string $userAgent,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Datos almacenados en notifications para el dashboard de plataforma.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'platform.demo_account_login',
            'message' => 'Se ha iniciado sesión con la cuenta de demostración.',
            'user_name' => $this->userName,
            'user_email' => $this->userEmail,
            'logged_in_at' => $this->loggedInAt,
            'ip_address' => $this->ipAddress,
            'access_type' => $this->accessType,
            'user_agent' => $this->userAgent,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Inicio de sesión en la cuenta de demostración')
            ->greeting('Se ha iniciado sesión con la cuenta demo.')
            ->line('Usuario: ' . $this->userName)
            ->line('Email: ' . $this->userEmail)
            ->line('Fecha y hora: ' . $this->loggedInAt . ' (Europe/Madrid)')
            ->line('Tipo de acceso: ' . $this->accessType)
            ->line('Dirección IP: ' . $this->ipAddress)
            ->line('Navegador o cliente: ' . $this->userAgent);
    }
}
