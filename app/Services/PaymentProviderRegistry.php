<?php

namespace App\Services;

use App\Contracts\PaymentProvider;
use RuntimeException;

class PaymentProviderRegistry
{
    public function __construct(
        private readonly ?array $providerClasses = null,
    ) {
    }

    public function resolve(string $name): PaymentProvider
    {
        $classes = $this->providerClasses
            ?? config('booking.payment_providers.providers', []);

        foreach ($classes as $class) {
            /** @var PaymentProvider $provider */
            $provider = app($class);

            if ($provider->name() === $name) {
                return $provider;
            }
        }

        throw new RuntimeException(
            "Payment provider [{$name}] is not configured.",
        );
    }
}