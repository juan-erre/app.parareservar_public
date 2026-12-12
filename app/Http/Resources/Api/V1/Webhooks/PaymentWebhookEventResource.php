<?php

namespace App\Http\Resources\Api\V1\Webhooks;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Es una clase de serialización segura que permite consultar el estado y el historial de los webhooks de pago procesados sin poner en riesgo información confidencial de las transacciones.
class PaymentWebhookEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [                                                    // No devolvemos payload: puede contener información sensible del proveedor y el registro completo sigue almacenado para auditoría.
            'id' => $this->id,
            'provider' => $this->provider,
            'event_id' => $this->event_id,
            'event_type' => $this->event_type,
            'status' => $this->status->value,
            'processed_at' => $this->processed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}