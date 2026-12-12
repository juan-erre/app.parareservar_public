<?php

namespace App\Services\Fees;

final readonly class FeeCalculationResult
{
    public function __construct(
        public float $fees,
        public float $feeTax,
        public float $donation,
        public array $items,
    ) {
    }
}