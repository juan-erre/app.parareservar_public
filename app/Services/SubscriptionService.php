<?php

namespace App\Services;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Es un servicio de suscripciones limpio, seguro y orientado a arquitecturas multi-tenant, que garantiza que las entidads solo puedan gestionar sus propias suscripciones y que los planes seleccionados sean siempre válidos y vigentes.
class SubscriptionService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function create(array $data): Subscription
    {
        return DB::transaction(function () use ($data): Subscription {
            $this->ensurePlanAcceptsSubscriptions($data['plan_id']);

            $subscription = Subscription::query()->create([
                ...$data,
                'entity_id' => $this->tenantContext->id(),
                'status' => $data['status']
                    ?? SubscriptionStatus::Active,
                'billing_period' => $data['billing_period']
                    ?? BillingPeriod::Monthly,
            ]);

            return $subscription->refresh();
        });
    }

    public function update(
        Subscription $subscription,
        array $data,
    ): Subscription {
        $this->ensureBelongsToCurrentTenant($subscription);

        return DB::transaction(function () use (
            $subscription,
            $data,
        ): Subscription {
            if (
                array_key_exists('plan_id', $data)
                && (string) $data['plan_id'] !== (string) $subscription->plan_id
            ) {
                $this->ensurePlanAcceptsSubscriptions($data['plan_id']);
            }

            $subscription->update($data);

            return $subscription->refresh();
        });
    }

    private function ensurePlanAcceptsSubscriptions(
        int|string $planId,
    ): void {
        $isAvailable = Plan::query()
            ->whereKey($planId)
            ->where('status', PlanStatus::Active->value)
            ->exists();

        if (! $isAvailable) {
            throw ValidationException::withMessages([
                'plan_id' => 'Este plan no está disponible para nuevas suscripciones.',
            ]);
        }
    }

    private function ensureBelongsToCurrentTenant(
        Subscription $subscription,
    ): void {
        if (
            $subscription->entity_id
            !== $this->tenantContext->id()
        ) {
            abort(404);
        }
    }
}
