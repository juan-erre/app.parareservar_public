<?php

// Es un fichero de configuracion que simplemente devuelve un array de configuración que después puedes consultar desde cualquier parte de Laravel.
return [
    'reservation_hold_minutes' => 15,       // Las reservas se mantienen bloqueadas durante 15 minutos.

    'ticket_transfer_expiry_hours' => 48,   // Una transferencia de entrada/ticket caduca después de 48 horas.

    'payment_webhooks' => [             
        'providers' => [],                  // no hay proveedores configurados en ese array
    ],

    'payment_providers' => [                // Nota: En producción seguirá vacío hasta que registremos un proveedor real.
        'providers' => [],
    ],
];


/// En el futuro se añden las clases reales: 
///    'providers' => [
///        \App\Payments\StripeWebhookProvider::class,
///        \App\Payments\PayPalWebhookProvider::class,