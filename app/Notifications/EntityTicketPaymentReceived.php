<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

final class EntityTicketPaymentReceived extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $paymentId,
        private readonly int $orderId,
        private readonly string $orderNumber,
        private readonly int $entityId,
        private readonly string $entityName,
        private readonly string $amount,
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
        return [
            'event' => 'entity.ticket_payment_received',
            'payment_id' => $this->paymentId,
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'entity_id' => $this->entityId,
            'entity_name' => $this->entityName,
            'amount' => $this->amount,
            'user_id' => $this->userId,
            'buyer_name' => $this->buyerName,
            'buyer_email' => $this->buyerEmail,
            'message' => 'Se ha recibido el pago de una entrada.',
        ];
    }
}
