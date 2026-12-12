<?php

namespace App\Contracts;

use App\Data\PaymentWebhookData;
use Illuminate\Http\Request;

interface PaymentWebhookProvider         
{
    public function name(): string;

    public function parseAndVerify(
        Request $request,
    ): PaymentWebhookData;
}

// Esto define una interfaz (contrato) en PHP para los proveedores de webhooks de pagos.