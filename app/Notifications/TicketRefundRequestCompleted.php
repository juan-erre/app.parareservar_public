<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

// Notificación tras solicitar una devolucion y ser completada
class TicketRefundRequestCompleted extends Notification
{
    public function __construct(
        private readonly int $refundRequestId,
        private readonly int $ticketId,
        private readonly int $refundId,
        private readonly string $amount,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'ticket_refund_request.completed',
            'ticket_refund_request_id' => $this->refundRequestId,
            'ticket_id' => $this->ticketId,
            'refund_id' => $this->refundId,
            'amount' => $this->amount,
        ];
    }
}