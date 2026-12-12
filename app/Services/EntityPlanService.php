<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Entity;
use App\Models\Plan;
use App\Models\PlanLimit;
use App\Models\Subscription;

// Es un servicio fundamental para implementar la lógica de control de acceso basada en planes (feature flagging y rate limiting por suscripción). Permite a cualquier otro componente de la aplicación saber de forma limpia y centralizada qué plan tiene una entidad, cuáles son sus límites numéricos y qué funcionalidades tiene permitidas usar.
class EntityPlanService
{
    public function currentSubscription(
        Entity $entity,
    ): ?Subscription {
        $now = now();

        return $entity->subscriptions()
            ->whereIn('status', [
                SubscriptionStatus::Trialing->value,
                SubscriptionStatus::Active->value,
                SubscriptionStatus::PastDue->value,
            ])
            ->where(
                'starts_at',
                '<=',
                $now,
            )
            ->where(function ($query) use ($now) {
                $query
                    ->whereNull('ends_at')
                    ->orWhere(
                        'ends_at',
                        '>=',
                        $now,
                    );
            })
            ->where(function ($query) use ($now) {
                $query
                    ->where(
                        'status',
                        '!=',
                        SubscriptionStatus::Trialing->value,
                    )
                    ->orWhereNull('trial_ends_at')
                    ->orWhere(
                        'trial_ends_at',
                        '>=',
                        $now,
                    );
            })
            ->with('plan')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->first();
    }

    public function latestSubscription(
        Entity $entity,
    ): ?Subscription {
        return $entity->subscriptions()
            ->with('plan')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->first();
    }

    public function currentPlan(
        Entity $entity,
    ): ?Plan {
        return $this
            ->currentSubscription($entity)
            ?->plan;
    }

    public function limit(
        Entity $entity,
        string $code,
    ): ?PlanLimit {
        $plan = $this->currentPlan($entity);

        if ($plan === null) {
            return null;
        }

        return $plan->limits()
            ->where('code', $code)
            ->first();
    }

    public function featureEnabled(
        Entity $entity,
        string $code,
    ): bool {
        $plan = $this->currentPlan($entity);

        if ($plan === null) {
            return false;
        }

        return $plan->features()
            ->where('code', $code)
            ->where('enabled', true)
            ->exists();
    }
}