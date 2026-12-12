<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Notificación al tener una suscripcion expirada
class PlatformSubscriptionExpired extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $subscriptionId,
        private readonly int $entityId,
        private readonly string $entityName,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'platform.subscription_expired',
            'subscription_id' => $this->subscriptionId,
            'entity_id' => $this->entityId,
            'entity_name' => $this->entityName,
            'message' => 'La suscripción ha expirado por impago.',
        ];
    }
}
