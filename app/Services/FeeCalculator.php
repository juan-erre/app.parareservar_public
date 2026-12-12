<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\FeeApplication;
use App\Enums\FeeCalculationType;
use App\Enums\FeeKind;
use App\Models\Entity;
use App\Models\FeeType;
use App\Services\Fees\FeeCalculationResult;

class FeeCalculator
{
    public function calculateForTicket(
        Entity $entity,
        int $quantity,
        float $subtotal,
    ): FeeCalculationResult {
        $feeTypes = FeeType::query()
            ->where('entity_id', $entity->id)
            ->where('application', FeeApplication::Ticket)
            ->where('status', ActiveStatus::Active)
            ->where('is_optional', false)
            ->orderBy('id')
            ->get();

        $fees = 0.00;
        $feeTax = 0.00;
        $donation = 0.00;
        $items = [];

        foreach ($feeTypes as $feeType) {
            $amount = $this->calculateAmount(
                $feeType,
                $quantity,
                $subtotal,
            );

            $tax = round(
                $amount * ((float) $feeType->tax_rate / 100),
                2,
            );

            if ($feeType->type === FeeKind::Donation) {
                $donation += $amount;
            } else {
                $fees += $amount;
                $feeTax += $tax;
            }

            $items[] = [
                'fee_type_id' => $feeType->id,
                'description' => $feeType->name_es,
                'calculation_type' =>
                    $feeType->calculation_type->value,
                'quantity' => $this->feeQuantity(
                    $feeType,
                    $quantity,
                ),
                'rate' => (float) $feeType->value,
                'amount' => $amount,
                'tax_rate' => (float) $feeType->tax_rate,
                'tax' => $tax,
            ];
        }

        return new FeeCalculationResult(
            fees: round($fees, 2),
            feeTax: round($feeTax, 2),
            donation: round($donation, 2),
            items: $items,
        );
    }

    private function calculateAmount(
        FeeType $feeType,
        int $quantity,
        float $subtotal,
    ): float {
        return match ($feeType->calculation_type) {
            FeeCalculationType::Fixed => round(
                (float) $feeType->value * $quantity,
                2,
            ),

            FeeCalculationType::Percentage => round(
                $subtotal * ((float) $feeType->value / 100),
                2,
            ),
        };
    }

    private function feeQuantity(
        FeeType $feeType,
        int $quantity,
    ): float {
        return match ($feeType->calculation_type) {
            FeeCalculationType::Fixed => (float) $quantity,
            FeeCalculationType::Percentage => 1.00,
        };
    }
}