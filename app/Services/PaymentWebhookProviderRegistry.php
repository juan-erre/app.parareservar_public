<?php

namespace App\Services;

use App\Contracts\PaymentWebhookProvider;
use RuntimeException;

class PaymentWebhookProviderRegistry
{
    /**
     * @param array<class-string<PaymentWebhookProvider>>|null $providerClasses
     */
    public function __construct(
        private readonly ?array $providerClasses = null,
    ) {
    }

    public function resolve(string $name): PaymentWebhookProvider
    {
        $providerClasses = $this->providerClasses
            ?? config('booking.payment_webhooks.providers', []);

        foreach ($providerClasses as $providerClass) {
            /** @var PaymentWebhookProvider $provider */
            $provider = app($providerClass);

            if ($provider->name() === $name) {
                return $provider;
            }
        }

        throw new RuntimeException(
            sprintf(
                'Payment webhook provider [%s] is not configured.',
                $name,
            ),
        );
    }
}