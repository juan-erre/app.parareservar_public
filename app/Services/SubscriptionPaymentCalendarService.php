<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Entity;
use App\Models\Subscription;
use App\Models\SubscriptionMonthlyHistory;
use App\Models\SubscriptionMonthlyPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Notifications\PlatformSubscriptionPaymentPending;
use App\Notifications\PlatformSubscriptionExpired;
use App\Notifications\EntitySubscriptionPaymentPending;
use App\Notifications\EntitySubscriptionExpired;

// Es el motor financiero y de control de cobros de la plataforma, encargado de automatizar el ciclo de vida de las suscripciones mediante un calendario mensual/anual, garantizando la trazabilidad de los pagos, la detección de morosidad y las alertas automáticas a los administradores.
class SubscriptionPaymentCalendarService
{

    public function __construct(
        private readonly EntityNotificationRecipientService $entityNotificationRecipientService,
    ) {
    }

    public function markAsPaid(
        Subscription $subscription,
        int $year,
        int $month,
        User $admin,
    ): SubscriptionMonthlyPayment {
        $this->validatePeriod($year, $month);

        return DB::transaction(function () use (
            $subscription,
            $year,
            $month,
            $admin,
        ): SubscriptionMonthlyPayment {
            $locked = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscription->id);

            $this->assertMonthIsNotAnnualLocked(
                $locked,
                $year,
                $month,
            );

            $payment = SubscriptionMonthlyPayment::query()
                ->firstOrCreate(
                    [
                        'subscription_id' => $locked->id,
                        'year' => $year,
                        'month' => $month,
                    ],
                    [
                        'recorded_at' => now(),
                        'recorded_by' => $admin->id,
                        'annual_payment' => false,
                    ],
                );

            $this->recalculateStatus($locked);

            return $payment;
        });
    }

    public function unmarkAsPaid(
        Subscription $subscription,
        int $year,
        int $month,
    ): void {
        $this->validatePeriod($year, $month);

        DB::transaction(function () use (
            $subscription,
            $year,
            $month,
        ): void {
            $locked = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscription->id);

            $this->assertMonthIsNotAnnualLocked(
                $locked,
                $year,
                $month,
            );

            SubscriptionMonthlyPayment::query()
                ->where('subscription_id', $locked->id)
                ->where('year', $year)
                ->where('month', $month)
                ->delete();

            $this->recalculateStatus($locked);
        });
    }

    public function markAnnualPeriodAsPaid(
        Subscription $subscription,
        CarbonInterface $startDate,
        User $admin,
    ): void {
        DB::transaction(function () use (
            $subscription,
            $startDate,
            $admin,
        ): void {
            $locked = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscription->id);

            $start = Carbon::parse($startDate)->startOfMonth();
            $currentMonth = now()->startOfMonth();
            $end = $start->copy()->addMonths(11)->endOfMonth();

            if (! $start->isSameMonth($currentMonth)) {
                throw ValidationException::withMessages([
                    'annual_payment' =>
                        'El ciclo anual debe comenzar en el mes actual.',
                ]);
            }

            if (
                $locked->annual_payment_until
                && $locked->annual_payment_until->greaterThanOrEqualTo(
                    $currentMonth,
                )
            ) {
                throw ValidationException::withMessages([
                    'annual_payment' =>
                        'Ya existe un periodo anual vigente.',
                ]);
            }

            for ($i = 0; $i < 12; $i++) {
                $date = $start->copy()->addMonths($i);

                $this->assertMonthIsNotArchived(
                    $locked,
                    $date->year,
                    $date->month,
                );

                $payment = SubscriptionMonthlyPayment::query()
                    ->where('subscription_id', $locked->id)
                    ->where('year', $date->year)
                    ->where('month', $date->month)
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    SubscriptionMonthlyPayment::query()->create([
                        'subscription_id' => $locked->id,
                        'year' => $date->year,
                        'month' => $date->month,
                        'recorded_at' => now(),
                        'recorded_by' => $admin->id,
                        'annual_payment' => true,
                    ]);
                }
            }

            $locked->update([
                'annual_payment_started_at' => $start->toDateString(),
                'annual_payment_until' => $end->toDateString(),
            ]);

            $this->recalculateStatus($locked);
        });
    }

    public function unmarkAnnualPeriodAsPaid(
        Subscription $subscription,
    ): void {
        DB::transaction(function () use ($subscription): void {
            $locked = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscription->id);

            $start = $locked->annual_payment_started_at;
            $end = $locked->annual_payment_until;

            if (! $start || ! $end) {
                throw ValidationException::withMessages([
                    'annual_payment' =>
                        'No hay un ciclo anual identificable que desmarcar.',
                ]);
            }

            $expectedEnd = $start->copy()
                ->startOfMonth()
                ->addMonths(11)
                ->endOfMonth();

            if (! $end->isSameDay($expectedEnd)) {
                throw ValidationException::withMessages([
                    'annual_payment' =>
                        'Las fechas del ciclo anual no son válidas.',
                ]);
            }

            $startYear = $start->year;
            $startMonth = $start->month;
            $endYear = $end->year;
            $endMonth = $end->month;

            SubscriptionMonthlyPayment::query()
                ->where('subscription_id', $locked->id)
                ->where('annual_payment', true)
                ->where(function ($query) use (
                    $startYear,
                    $startMonth,
                    $endYear,
                    $endMonth,
                ): void {
                    $query->where(function ($query) use (
                        $startYear,
                        $startMonth,
                    ): void {
                        $query->where('year', $startYear)
                            ->where('month', '>=', $startMonth);
                    })->orWhere(function ($query) use (
                        $startYear,
                        $endYear,
                        $endMonth,
                    ): void {
                        $query->where('year', '>', $startYear)
                            ->where(function ($query) use (
                                $endYear,
                                $endMonth,
                            ): void {
                                $query->where('year', '<', $endYear)
                                    ->orWhere(function ($query) use (
                                        $endYear,
                                        $endMonth,
                                    ): void {
                                        $query->where('year', $endYear)
                                            ->where('month', '<=', $endMonth);
                                    });
                            });
                    });
                })
                ->delete();

            $locked->update([
                'annual_payment_started_at' => null,
                'annual_payment_until' => null,
            ]);

            $this->recalculateStatus($locked);
        });
    }

    /**
     * Calcula el estado derivado de los pagos sin alterar
     * los estados manuales almacenados en la suscripción.
     */
    public function calculateCalendarStatus(
        Subscription $subscription,
        ?CarbonInterface $referenceDate = null,
    ): SubscriptionStatus {
        $subscription->refresh();
        $subscription->loadMissing('plan');

        if (
            $subscription->plan
            && (float) $subscription->plan->price_monthly === 0.0
            && (float) $subscription->plan->price_yearly === 0.0
        ) {
            return SubscriptionStatus::Active;
        }

        $current = Carbon::parse($referenceDate ?? now())
            ->startOfMonth();

        $previous = $current->copy()->subMonth();
        $twoMonthsAgo = $current->copy()->subMonths(2);

        $paidMonths = $subscription->monthlyPayments()
            ->where(function ($query) use (
                $current,
                $previous,
                $twoMonthsAgo,
            ): void {
                foreach (
                    [$current, $previous, $twoMonthsAgo] as $index => $date
                ) {
                    $method = $index === 0 ? 'where' : 'orWhere';

                    $query->{$method}(function ($query) use ($date): void {
                        $query->where('year', $date->year)
                            ->where('month', $date->month);
                    });
                }
            })
            ->get(['year', 'month'])
            ->map(
                fn (SubscriptionMonthlyPayment $payment): string =>
                    sprintf('%04d-%02d', $payment->year, $payment->month),
            )
            ->all();

        $currentKey = $current->format('Y-m');
        $previousKey = $previous->format('Y-m');
        $twoMonthsAgoKey = $twoMonthsAgo->format('Y-m');

        if (in_array($currentKey, $paidMonths, true)) {
            return SubscriptionStatus::Active;
        }

        if (in_array($previousKey, $paidMonths, true)) {
            return SubscriptionStatus::PastDue;
        }

        if (
            ! in_array($previousKey, $paidMonths, true)
            && ! in_array($twoMonthsAgoKey, $paidMonths, true)
        ) {
            return SubscriptionStatus::Expired;
        }

        return SubscriptionStatus::PastDue;
    }

    public function recalculateStatus(
        Subscription $subscription,
        ?CarbonInterface $referenceDate = null,
    ): Subscription {
        $subscription->refresh();
        $subscription->loadMissing('plan');

        $isFreePlan = $subscription->plan
            && (float) $subscription->plan->price_monthly === 0.0
            && (float) $subscription->plan->price_yearly === 0.0;

        $currentStatus = $subscription->status instanceof SubscriptionStatus
            ? $subscription->status
            : SubscriptionStatus::tryFrom((string) $subscription->status);

        if ($isFreePlan) {
            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'ends_at' => null,
                'cancelled_at' => null,
            ]);
        } elseif (! in_array($currentStatus, [
            SubscriptionStatus::Trialing,
            SubscriptionStatus::Paused,
            SubscriptionStatus::Cancelled,
        ], true)) {
            $newStatus = $this->calculateCalendarStatus(
                $subscription,
                $referenceDate,
            );

           
            if ($currentStatus !== $newStatus) {
                $subscription->update([
                    'status' => $newStatus,
                    'ends_at' => $newStatus === SubscriptionStatus::Expired
                        ? now()
                        : null,
                ]);

                if (in_array($newStatus, [
                    SubscriptionStatus::PastDue,
                    SubscriptionStatus::Expired,
                ], true)) {
                    $entity = Entity::query()->find($subscription->entity_id);

                    if ($entity) {
                        $admins = User::query()
                            ->where('is_platform_admin', true)
                            ->get();

                        $notification = match ($newStatus) {
                            SubscriptionStatus::PastDue =>
                                new PlatformSubscriptionPaymentPending(
                                    $subscription->id,
                                    $entity->id,
                                    $entity->name,
                                ),

                            SubscriptionStatus::Expired =>
                                new PlatformSubscriptionExpired(
                                    $subscription->id,
                                    $entity->id,
                                    $entity->name,
                                ),

                            default => null,
                        };

                        if ($notification !== null && $admins->isNotEmpty()) {
                            app(SafeNotificationSender::class)->sendToMany(
                                $admins,
                                $notification,
                                'subscription.status.platform_admin',
                                [
                                    'subscription_id' => $subscription->id,
                                    'entity_id' => $entity->id,
                                ],
                            );
                        }

                        $entityNotification = match ($newStatus) {
                            SubscriptionStatus::PastDue =>
                                new EntitySubscriptionPaymentPending(
                                    $subscription->id,
                                    $entity->id,
                                    $entity->name,
                                ),

                            SubscriptionStatus::Expired =>
                                new EntitySubscriptionExpired(
                                    $subscription->id,
                                    $entity->id,
                                    $entity->name,
                                ),

                            default => null,
                        };

                        if ($entityNotification !== null) {
                            DB::afterCommit(function () use (
                                $entity,
                                $entityNotification,
                            ): void {
                                $recipients = $this->entityNotificationRecipientService
                                    ->recipients($entity);

                                if ($recipients->isNotEmpty()) {
                                    app(SafeNotificationSender::class)->sendToMany(
                                        $recipients,
                                        $entityNotification,
                                        'subscription.status.entity_members',
                                        [
                                            'subscription_id' => $subscription->id,
                                            'entity_id' => $entity->id,
                                        ],
                                    );
                                }
                            });
                        }
                    }
                }
            }

        }

        $subscription->refresh();

        $entity = Entity::query()->find($subscription->entity_id);

        if ($entity) {
            app(EntityStatusService::class)->synchronize($entity);
        }

        return $subscription;
    }

    private function assertMonthIsNotAnnualLocked(
        Subscription $subscription,
        int $year,
        int $month,
    ): void {
        $this->assertMonthIsNotArchived($subscription, $year, $month);

        $cutoff = now()->startOfMonth()->subMonth();
        $date = Carbon::create($year, $month, 1)->startOfMonth();

        if ($date->lt($cutoff)) {
            throw ValidationException::withMessages([
                'month' => 'Este mes está bloqueado por antigüedad.',
            ]);
        }

        if (! $subscription->annual_payment_until) {
            return;
        }

        $start = now()->startOfMonth();
        $end = $subscription->annual_payment_until->copy()->startOfMonth();

        if ($date->betweenIncluded($start, $end)) {
            throw ValidationException::withMessages([
                'month' => 'Este mes está bloqueado por el pago anual.',
            ]);
        }
    }

    private function assertMonthIsNotArchived(
        Subscription $subscription,
        int $year,
        int $month,
    ): void {
        $archived = SubscriptionMonthlyHistory::query()
            ->where('entity_id', $subscription->entity_id)
            ->where('year', $year)
            ->where('month', $month)
            ->exists();

        if ($archived) {
            throw ValidationException::withMessages([
                'month' =>
                    'Este mes ya está archivado y no se puede modificar.',
            ]);
        }
    }

    private function validatePeriod(int $year, int $month): void
    {
        if ($year < 1 || $month < 1 || $month > 12) {
            throw ValidationException::withMessages([
                'month' => 'El año o el mes indicado no es válido.',
            ]);
        }
    }
}
