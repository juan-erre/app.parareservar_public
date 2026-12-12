<?php

namespace App\Contracts;

use App\Data\PaymentProviderResult;
use App\Models\Payment;

interface PaymentProvider
{
    public function name(): string;

    public function create(Payment $payment): PaymentProviderResult;
}

// Utilizamos una interfaz, asi PaymentService no sabrá si detrás hay Stripe, Redsys o cualquier otro sistema.
// Y todos los proveedores estarán obligados a devolver la misma estructura.