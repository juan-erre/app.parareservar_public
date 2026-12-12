<?php

namespace App\Services;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Entity;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Es el servicio encargado de orquestar los cambios de planes de los inquilinos (tenants) a nivel de superadministración. Decide inteligentemente si debe actualizar el estado de la suscripción actual (si el plan se mantiene) o realizar una transición limpia dando de baja el plan viejo y creando uno nuevo.
class PlatformEntitySubscriptionService
{
    public function __construct(
        private readonly EntityPlanService $entityPlanService,
    ) {
    }

    public function sync(
        Entity $entity,
        ?int $planId,
        SubscriptionStatus $requestedStatus = SubscriptionStatus::Active,
    ): ?Subscription {
        return DB::transaction(function () use (
            $entity,
            $planId,
            $requestedStatus,
        ): ?Subscription {
            // Recuperar la última suscripción, aunque esté pausada,
            // cancelada o expirada.
            $currentSubscription = $this->entityPlanService
                ->latestSubscription($entity);

            if ($planId === null) {
                if ($currentSubscription !== null) {
                    $this->endSubscription($currentSubscription);
                }

                return null;
            }

            $plan = Plan::query()
                ->whereKey($planId)
                ->where('status', PlanStatus::Active->value)
                ->first();

            if ($plan === null) {
                throw ValidationException::withMessages([
                    'subscription_plan_id' =>
                        'El plan seleccionado no está disponible.',
                ]);
            }

            // Si el plan no ha cambiado, actualizar el mismo registro.
            if (
                $currentSubscription !== null
                && (int) $currentSubscription->plan_id === (int) $plan->id
            ) {
                $currentStatus = $currentSubscription->status
                    instanceof SubscriptionStatus
                        ? $currentSubscription->status
                        : SubscriptionStatus::tryFrom(
                            (string) $currentSubscription->status,
                        );

                $attributes = [
                    'status' => $requestedStatus,
                    'ends_at' => in_array($requestedStatus, [
                        SubscriptionStatus::Cancelled,
                        SubscriptionStatus::Expired,
                    ], true)
                        ? (
                            $currentStatus === $requestedStatus
                                ? $currentSubscription->ends_at ?? now()
                                : now()
                        )
                        : null,
                    'cancelled_at' => $requestedStatus === SubscriptionStatus::Cancelled
                        ? (
                            $currentStatus === SubscriptionStatus::Cancelled
                                ? $currentSubscription->cancelled_at ?? now()
                                : now()
                        )
                        : null,
                ];

                $currentSubscription->update($attributes);

                // No se modifican los pagos, el ciclo anual,
                // las fechas de inicio ni el ID de la suscripción.
                return $currentSubscription->refresh();
            }

            // Solo si cambia el plan, finalizar la suscripción anterior
            // y crear un registro nuevo.
            if ($currentSubscription !== null) {
                $this->endSubscription($currentSubscription);
            }

            return Subscription::query()->create([
                'entity_id' => $entity->id,
                'plan_id' => $plan->id,
                'status' => $requestedStatus,
                'provider' => null,
                'provider_subscription_id' => null,
                'billing_period' => BillingPeriod::Monthly,
                'starts_at' => now(),
                'ends_at' => null,
                'trial_ends_at' => null,
                'cancelled_at' => null,
            ]);
        });
    }

    private function endSubscription(
        Subscription $subscription,
    ): void {
        $subscription->update([
            'ends_at' => now(),
            'cancelled_at' => now(),
            'status' => SubscriptionStatus::Cancelled,
        ]);
    }
}
