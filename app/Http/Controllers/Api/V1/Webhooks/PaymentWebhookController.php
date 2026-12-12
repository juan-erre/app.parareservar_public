<?php

namespace App\Http\Controllers\Api\V1\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\PaymentWebhookEventService;
use App\Services\PaymentWebhookProviderRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

// Es el controlador encargado de mantener sincronizado tu sistema con las pasarelas de pago externas, asegurando que cada notificación de cobro, fallo o suscripción sea verificada criptográficamente y procesada de forma ordenada y segura.
class PaymentWebhookController extends Controller
{
    public function handle(
        Request $request,
        string $provider,
        PaymentWebhookProviderRegistry $providerRegistry,
        PaymentWebhookEventService $eventService,
    ): JsonResponse {
        try {
            $webhookProvider = $providerRegistry->resolve($provider);
        } catch (RuntimeException) {
            abort(404);
        }

        $data = $webhookProvider->parseAndVerify($request);

        abort_if(
            $data->provider !== $provider,
            400,
            'The webhook provider does not match the route provider.',
        );

        $event = $eventService->process(
            provider: $data->provider,
            eventId: $data->eventId,
            eventType: $data->eventType,
            payload: $data->payload,
        );

        return response()->json([
            'status' => $event->status->value,
        ]);
    }
}