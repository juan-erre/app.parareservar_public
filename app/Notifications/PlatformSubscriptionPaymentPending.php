<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Notificación al tener una suscripcion en pendiente de pago
class PlatformSubscriptionPaymentPending extends Notification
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
            'event' => 'platform.subscription_payment_pending',
            'subscription_id' => $this->subscriptionId,
            'entity_id' => $this->entityId,
            'entity_name' => $this->entityName,
            'message' => 'La suscripción tiene un pago pendiente.',
        ];
    }
}
