<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class EntityReservationCompleted extends Notification
{
    public function __construct(
        private readonly int $reservationId,
        private readonly int $entityId,
        private readonly string $entityName,
        private readonly string $activityName,
        private readonly int $activitySessionId,
        private readonly ?string $startsAt,
        private readonly int $quantity,
        private readonly ?int $userId,
        private readonly ?string $buyerName,
        private readonly ?string $buyerEmail,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $message = 'Se ha confirmado una reserva para '
            . $this->activityName
            . '.';

        return [
            'event' => 'entity.reservation_completed',
            'reservation_id' => $this->reservationId,
            'entity_id' => $this->entityId,
            'entity_name' => $this->entityName,
            'activity_name' => $this->activityName,
            'activity_session_id' => $this->activitySessionId,
            'starts_at' => $this->startsAt,
            'quantity' => $this->quantity,
            'user_id' => $this->userId,
            'buyer_name' => $this->buyerName,
            'buyer_email' => $this->buyerEmail,
            'message' => $message,
        ];
    }
}
