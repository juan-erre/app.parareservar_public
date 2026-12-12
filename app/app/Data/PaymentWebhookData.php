<?php

namespace App\Data;

final readonly class PaymentWebhookData    
{
    public function __construct(
        public string $provider,
        public string $eventId,
        public string $eventType,
        public array $payload,
    ) {
    }
}

 // Esto es un DTO (Data Transfer Object). En tu arquitectura, PaymentWebhookData sirve para normalizar los datos de un webhook, independientemente de qué proveedor los haya