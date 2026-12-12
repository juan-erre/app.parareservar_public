<?php

namespace App\Filament\Platform\Widgets;

use App\Models\Entity;
use App\Models\Subscription;
use App\Models\SubscriptionMonthlyPayment;
use App\Services\EntityPlanService;
use App\Services\SubscriptionPaymentCalendarService;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use App\Models\SubscriptionMonthlyHistory;
use App\Services\SubscriptionMonthlyHistoryService;
use App\Services\EntityStatusService;

class SubscriptionPaymentCalendar extends Widget
{
    protected string $view = 'filament.widgets.subscription-payment-calendar';

    protected int|string|array $columnSpan = 'full';

    public ?int $entityId = null;

    public function mount(?int $entityId = null): void
    {
        $this->entityId = $entityId;
    }


    public function getViewData(): array
    {
        $entity = $this->getEntity();

        if (! $entity) {
            return [
                'calendarYears' => [],
                'subscription' => null,
            ];
        }

        // El archivado se ejecuta al cargar el calendario,
        // únicamente para administradores de plataforma.
        if (Auth::user()?->is_platform_admin) {
            app(SubscriptionMonthlyHistoryService::class)
                ->archivePaidMonthsForEntity($entity);
        }

        $subscription = $this->getSubscription();

        if (
            ! $subscription
            || ! $subscription->plan
            || (
                (float) $subscription->plan->price_monthly === 0.0
                && (float) $subscription->plan->price_yearly === 0.0
            )
        ) {
            return [
                'calendarYears' => [],
                'subscription' => null,
            ];
        }

        $today = now();

        $payments = $subscription->monthlyPayments()
            ->with('recordedBy')
            ->get()
            ->keyBy(
                fn (SubscriptionMonthlyPayment $payment): string =>
                    sprintf('%04d-%02d', $payment->year, $payment->month)
            );

        $history = SubscriptionMonthlyHistory::query()
            ->where('entity_id', $entity->id)
            ->get()
            ->keyBy(
                fn (SubscriptionMonthlyHistory $record): string =>
                    sprintf('%04d-%02d', $record->year, $record->month)
            );

        $historyUserIds = $history
            ->pluck('recorded_by')
            ->filter()
            ->unique()
            ->values();

        $historyUsers = \App\Models\User::query()
            ->whereIn('id', $historyUserIds)
            ->get()
            ->keyBy('id');

        $calendarYears = [];

        foreach (range($today->year - 1, $today->year + 1) as $year) {
            $months = [];

            foreach (range(1, 12) as $month) {
                $date = $today->copy()->setDate($year, $month, 1);
                $key = sprintf('%04d-%02d', $year, $month);

                $payment = $payments->get($key);
                $archived = $history->get($key);

                $paid = $payment !== null || $archived !== null;

                $monthDate = $date->copy()->startOfMonth();

                $annualStart = $subscription->annual_payment_started_at
                    ? $subscription->annual_payment_started_at->copy()->startOfMonth()
                    : null;

                $annualEnd = $subscription->annual_payment_until
                    ? $subscription->annual_payment_until->copy()->startOfMonth()
                    : null;

                $isAnnualPaidMonth = (bool) ($payment?->annual_payment)
                    || (
                        $annualStart !== null
                        && $annualEnd !== null
                        && $monthDate->betweenIncluded($annualStart, $annualEnd)
                    );

                $amount = null;

                if ($paid) {
                    $amount = $isAnnualPaidMonth
                        ? (float) $subscription->plan->price_yearly / 12
                        : (float) $subscription->plan->price_monthly;
                }

                $months[] = [
                    'year' => $year,
                    'month' => $month,
                    'label' => $date->translatedFormat('M'),
                    'key' => $key,
                    'paid' => $payment !== null || $archived !== null,
                    'amount' => $amount,
                    'archived' => $archived !== null,
                    'locked' => $this->isMonthLocked(
                        $year,
                        $month,
                        $subscription,
                    ),
                    'color' => $date->isSameMonth($today)
                        ? 'warning'
                        : (
                            $date->lt($today->copy()->startOfMonth())
                                ? 'gray'
                                : 'info'
                        ),
                    'recorded_at' => $payment?->recorded_at
                        ?? $archived?->recorded_at,
                    'recorded_by' => $payment?->recordedBy?->email
                        ?? (
                            $archived?->recorded_by
                                ? $historyUsers->get($archived->recorded_by)?->email
                                : null
                        ),
                ];
            }

            $calendarYears[] = [
                'year' => $year,
                'months' => $months,
            ];
        }

        return [
            'calendarYears' => $calendarYears,
            'subscription' => $subscription,
        ];
    }

    public function toggleMonth(int $year, int $month): void
    {
        abort_unless(Auth::user()?->is_platform_admin, 403);
        abort_unless($month >= 1 && $month <= 12, 422);

        $subscription = $this->getSubscription();

        abort_unless($subscription, 404);

        $archived = SubscriptionMonthlyHistory::query()
            ->where('entity_id', $subscription->entity_id)
            ->where('year', $year)
            ->where('month', $month)
            ->exists();

        abort_if(
            $archived,
            403,
            'Este mes está archivado y no se puede modificar.',
        );

        abort_if(
            $this->isMonthLocked($year, $month, $subscription),
            403,
            'Este mes está bloqueado por antigüedad o por el pago anual.',
        );

        $payment = $subscription->monthlyPayments()
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        if ($payment) {
            app(SubscriptionPaymentCalendarService::class)
                ->unmarkAsPaid($subscription, $year, $month);
        } else {
            app(SubscriptionPaymentCalendarService::class)
                ->markAsPaid(
                    $subscription,
                    $year,
                    $month,
                    Auth::user(),
                );
        }
 
        app(EntityStatusService::class)->synchronize(
            Entity::query()->findOrFail($subscription->entity_id),
        );

        Notification::make()
            ->title(
                $payment
                    ? 'Pago desmarcado'
                    : 'Mes marcado como pagado'
            )
            ->success()
            ->send();
    }

    public function isPaidTwelveMonths(): bool
    {
        $subscription = $this->getSubscription();

        if (! $subscription?->annual_payment_until) {
            return false;
        }

        $expectedEnd = now()
            ->startOfMonth()
            ->addMonths(11)
            ->endOfMonth();

        return $subscription->annual_payment_until->isSameDay($expectedEnd);
    }

    public function togglePaidTwelveMonths(bool $paid): void
    {
        abort_unless(Auth::user()?->is_platform_admin, 403);

        $subscription = $this->getSubscription();

        abort_unless($subscription, 404);

        $service = app(SubscriptionPaymentCalendarService::class);

        if ($paid) {
            $service->markAnnualPeriodAsPaid(
                $subscription,
                now()->startOfMonth(),
                Auth::user(),
            );
        } else {
            abort_unless(
                $subscription->annual_payment_started_at !== null
                    && $subscription->annual_payment_until !== null,
                422,
                'La suscripción no tiene un ciclo anual identificable.',
            );

            $service->unmarkAnnualPeriodAsPaid($subscription);
        }

        app(EntityStatusService::class)->synchronize(
            Entity::query()->findOrFail($subscription->entity_id),
        );

        Notification::make()
            ->title(
                $paid
                    ? 'Doce meses registrados como pagados'
                    : 'Pago anual desmarcado'
            )
            ->success()
            ->send();
    }


    private function isMonthLocked(
        int $year,
        int $month,
        Subscription $subscription,
    ): bool {
        $monthDate = now()
            ->startOfMonth()
            ->setDate($year, $month, 1);

        // Los meses anteriores al inmediatamente anterior
        // quedan bloqueados permanentemente.
        $cutoff = now()->startOfMonth()->subMonth();

        if ($monthDate->lt($cutoff)) {
            return true;
        }

        // Los meses cubiertos por el ciclo anual también
        // quedan bloqueados mientras ese ciclo esté vigente.
        if (! $subscription->annual_payment_until) {
            return false;
        }

        $startDate = now()->startOfMonth();

        $endDate = $subscription->annual_payment_until
            ->copy()
            ->startOfMonth();

        return $monthDate->betweenIncluded($startDate, $endDate);
    }


    private function getSubscription(): ?Subscription
    {
        $entity = $this->getEntity();

        if (! $entity) {
            return null;
        }

        return app(EntityPlanService::class)
            ->latestSubscription($entity);
    }

    private function getEntity(): ?Entity
    {
        if (! $this->entityId) {
            return null;
        }

        return Entity::query()->find($this->entityId);
    }
}
