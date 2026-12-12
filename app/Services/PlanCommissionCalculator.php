<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanCommissionTier;

class PlanCommissionCalculator
{
    public function calculateForTicket(
        Plan $plan,
        string|float|int $pvp,
    ): array {
        $pvpCents = $this->toCents($pvp);

        $fixedCents = $this->toCents(
            $plan->commission_fixed_amount,
        );

        $tier = $plan->commissionTiers()
            ->where('min_pvp', '<=', $pvp)
            ->where(function ($query) use ($pvp) {
                $query
                    ->whereNull('max_pvp')
                    ->orWhere('max_pvp', '>', $pvp);
            })
            ->orderByDesc('min_pvp')
            ->first();

        $percentage = $tier !== null
            ? (string) $tier->percentage
            : '0.00';

        $percentageHundredths = $this->toPercentageHundredths(
            $percentage,
        );

        $percentageCents = intdiv(
            ($pvpCents * $percentageHundredths) + 5000,
            10000,
        );

        $totalCents = $fixedCents + $percentageCents;

        return [
            'fixed_amount' => $this->fromCents(
                $fixedCents,
            ),
            'percentage' => $percentage,
            'percentage_amount' => $this->fromCents(
                $percentageCents,
            ),
            'total' => $this->fromCents(
                $totalCents,
            ),
            'tier_id' => $tier?->id,
        ];
    }

    public function calculateForQuantity(
        Plan $plan,
        string|float|int $pvp,
        int $quantity,
    ): array {
        $perTicket = $this->calculateForTicket(
            $plan,
            $pvp,
        );

        $totalCents = $this->toCents(
            $perTicket['total'],
        ) * $quantity;

        return [
            ...$perTicket,
            'quantity' => $quantity,
            'total' => $this->fromCents($totalCents),
        ];
    }

    private function toCents(
        string|float|int|null $value,
    ): int {
        $normalized = number_format(
            (float) ($value ?? 0),
            2,
            '.',
            '',
        );

        [$whole, $decimal] = array_pad(
            explode('.', $normalized),
            2,
            '0',
        );

        return ((int) $whole * 100)
            + (int) str_pad(
                substr($decimal, 0, 2),
                2,
                '0',
            );
    }

    private function toPercentageHundredths(
        string $percentage,
    ): int {
        $normalized = number_format(
            (float) $percentage,
            2,
            '.',
            '',
        );

        [$whole, $decimal] = array_pad(
            explode('.', $normalized),
            2,
            '0',
        );

        return ((int) $whole * 100)
            + (int) str_pad(
                substr($decimal, 0, 2),
                2,
                '0',
            );
    }

    private function fromCents(int $cents): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($cents, 100),
            $cents % 100,
        );
    }
}