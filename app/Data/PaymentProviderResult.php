<?php

namespace App\Data;

final readonly class PaymentProviderResult
{
    public function __construct(
        public ?string $providerPaymentId = null,
        public ?string $checkoutUrl = null,
        public array $metadata = [],
    ) {
    }
}

/* De momento contemplamos tres datos:
    providerPaymentId: identificador del pago en el proveedor.
    checkoutUrl: URL de pago/redirección, útil para proveedores que necesiten checkout externo. (No todos los proveedores lo necesitan)
    metadata: información adicional específica del proveedor.
*/