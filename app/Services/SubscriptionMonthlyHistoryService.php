<?php

namespace App\Services;

use App\Models\Entity;
use App\Models\Subscription;
use App\Models\SubscriptionMonthlyHistory;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Es un servicio especializado en gestión de ciclos contables e históricos. Permite congelar y asegurar los datos financieros de meses pasados (protegiéndolos contra modificaciones accidentales) mientras optimiza el rendimiento del sistema al purgar las tablas activas de pagos antiguos.
class SubscriptionMonthlyHistoryService
{
    public function archivePaidMonthsForEntity(Entity $entity): void
    {
        DB::transaction(function () use ($entity): void {
            // El mes inmediatamente anterior sigue siendo editable.
            // Solo se archivan meses anteriores a ese mes.
            $cutoff = now()->startOfMonth()->subMonth();

            $subscriptions = Subscription::query()
                ->where('entity_id', $entity->id)
                ->with('plan')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($subscriptions as $subscription) {
                $payments = $subscription->monthlyPayments()
                    ->where(function ($query) use ($cutoff): void {
                        $query->where('year', '<', $cutoff->year)
                            ->orWhere(function ($query) use ($cutoff): void {
                                $query->where('year', $cutoff->year)
                                    ->where('month', '<', $cutoff->month);
                            });
                    })
                    ->orderBy('year')
                    ->orderBy('month')
                    ->lockForUpdate()
                    ->get();

                foreach ($payments as $payment) {
                    $history = SubscriptionMonthlyHistory::query()
                        ->where('entity_id', $subscription->entity_id)
                        ->where('year', $payment->year)
                        ->where('month', $payment->month)
                        ->lockForUpdate()
                        ->first();

                    if ($history) {
                        // No sobrescribir un registro histórico existente.
                        // La transacción evita borrar el pago si hay conflicto.
                        if (
                            $history->status !== 'paid'
                            || $history->subscription_id !== $subscription->id
                        ) {
                            throw new RuntimeException(
                                "Conflicto en el historial del mes {$payment->year}-{$payment->month}."
                            );
                        }
                    } else {
                        $history = SubscriptionMonthlyHistory::query()->create([
                            'entity_id' => $subscription->entity_id,
                            'year' => $payment->year,
                            'month' => $payment->month,
                            'status' => 'paid',
                            'subscription_id' => $subscription->id,
                            'plan_id' => $subscription->plan_id,
                            'plan_name' => $subscription->plan?->name,
                            'price_monthly' => $subscription->plan?->price_monthly ?? 0,
                            'price_yearly' => $subscription->plan?->price_yearly ?? 0,
                            'billing_period' => $subscription->billing_period?->value
                                ?? $subscription->billing_period,
                            'recorded_at' => $payment->recorded_at,
                            'recorded_by' => $payment->recorded_by,
                            'annual_payment' => $payment->annual_payment,
                            'archived_at' => now(),
                        ]);
                    }

                    // El pago solo se elimina después de confirmar el historial.
                    $payment->delete();
                }
            }
        });
    }
}
