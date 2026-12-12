<?php

namespace App\Services;

class PvpTaxCalculator
{
    public function splitForQuantity(
        string|float|int $unitPvp,
        string|float|int $taxRate,
        int $quantity,
    ): array {
        $unitPvpCents = $this->toCents($unitPvp);
        $grossCents = $unitPvpCents * $quantity;

        $taxRateHundredths = $this->toHundredths($taxRate);

        if ($taxRateHundredths === 0) {
            return [
                'unit_pvp' => $this->fromCents($unitPvpCents),
                'pvp' => $this->fromCents($grossCents),
                'base' => $this->fromCents($grossCents),
                'tax' => '0.00',
            ];
        }

        $denominator = 10000 + $taxRateHundredths;

        $baseCents = intdiv(
            ($grossCents * 10000) + intdiv($denominator, 2),
            $denominator,
        );

        $taxCents = $grossCents - $baseCents;

        return [
            'unit_pvp' => $this->fromCents($unitPvpCents),
            'pvp' => $this->fromCents($grossCents),
            'base' => $this->fromCents($baseCents),
            'tax' => $this->fromCents($taxCents),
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

    private function toHundredths(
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

    private function fromCents(int $cents): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($cents, 100),
            $cents % 100,
        );
    }
}