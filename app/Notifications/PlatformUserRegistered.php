<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Notificación al registra un usuario
class PlatformUserRegistered extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $userId,
        private readonly string $userName,
        private readonly string $userEmail,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'platform.user_registered',
            'user_id' => $this->userId,
            'user_name' => $this->userName,
            'user_email' => $this->userEmail,
            'message' => 'Se ha registrado un nuevo usuario.',
        ];
    }
}
