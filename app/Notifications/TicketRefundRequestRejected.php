<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

// Notificación tras solicitar una devolucion y ser denegada
class TicketRefundRequestRejected extends Notification
{
    public function __construct(
        private readonly int $refundRequestId,
        private readonly int $ticketId,
        private readonly ?string $note,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'ticket_refund_request.rejected',
            'ticket_refund_request_id' => $this->refundRequestId,
            'ticket_id' => $this->ticketId,
            'note' => $this->note,
        ];
    }
}