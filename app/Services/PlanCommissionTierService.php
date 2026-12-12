<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanCommissionTier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Es un servicio especializado en el control de reglas comerciales y de comisiones, garantizando que los rangos de precios (PVP) configurados para los diferentes tramos de un plan sean coherentes, lógicos y estén completamente libres de solapamientos o inconsistencias numéricas.
class PlanCommissionTierService
{
    public function create(
        Plan $plan,
        array $data,
    ): PlanCommissionTier {
        return DB::transaction(function () use (
            $plan,
            $data,
        ): PlanCommissionTier {
            $minPvp = (float) $data['min_pvp'];

            $maxPvp = isset($data['max_pvp'])
                ? (float) $data['max_pvp']
                : null;

            $this->ensureNoOverlap(
                $plan,
                $minPvp,
                $maxPvp,
            );

            return $plan->commissionTiers()->create($data);
        });
    }

    public function update(
        PlanCommissionTier $tier,
        array $data,
    ): PlanCommissionTier {
        return DB::transaction(function () use (
            $tier,
            $data,
        ): PlanCommissionTier {
            $tier->loadMissing('plan');

            $minPvp = array_key_exists('min_pvp', $data)
                ? (float) $data['min_pvp']
                : (float) $tier->min_pvp;

            $maxPvp = array_key_exists('max_pvp', $data)
                ? (
                    $data['max_pvp'] !== null
                        && $data['max_pvp'] !== ''
                    ? (float) $data['max_pvp']
                    : null
                )
                : (
                    $tier->max_pvp !== null
                        ? (float) $tier->max_pvp
                        : null
                );

            $this->ensureNoOverlap(
                $tier->plan,
                $minPvp,
                $maxPvp,
                $tier->id,
            );

            $tier->update($data);

            return $tier->refresh();
        });
    }

    public function delete(
        PlanCommissionTier $tier,
    ): void {
        $tier->delete();
    }

    private function ensureNoOverlap(
        Plan $plan,
        float $minPvp,
        ?float $maxPvp,
        ?int $ignoreId = null,
    ): void {
        if ($maxPvp !== null && $maxPvp <= $minPvp) {
            throw ValidationException::withMessages([
                'max_pvp' => [
                    'El PVP máximo debe ser superior al PVP mínimo.',
                ],
            ]);
        }

        $overlap = $plan->commissionTiers()
            ->when(
                $ignoreId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $ignoreId,
                ),
            )
            ->get()
            ->contains(function (
                PlanCommissionTier $existing,
            ) use (
                $minPvp,
                $maxPvp,
            ): bool {
                $existingMin = (float) $existing->min_pvp;

                $existingMax = $existing->max_pvp !== null
                    ? (float) $existing->max_pvp
                    : null;

                // El nuevo tramo empieza dentro del tramo existente.
                $newMinInsideExisting =
                    $minPvp >= $existingMin
                    && (
                        $existingMax === null
                        || $minPvp < $existingMax
                    );

                // El tramo existente empieza dentro del nuevo tramo.
                $existingMinInsideNew =
                    $existingMin >= $minPvp
                    && (
                        $maxPvp === null
                        || $existingMin < $maxPvp
                    );

                return $newMinInsideExisting
                    || $existingMinInsideNew;
            });

        if ($overlap) {
            throw ValidationException::withMessages([
                'min_pvp' => [
                    'Este tramo se solapa con otro tramo de comisión del mismo plan. Modifica los límites para evitar el solapamiento.',
                ],
            ]);
        }
    }
}
