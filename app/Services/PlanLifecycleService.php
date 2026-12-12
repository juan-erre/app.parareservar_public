<?php

namespace App\Services;

use App\Enums\PlanStatus;
use App\Models\Plan;
use Illuminate\Validation\ValidationException;

// Es un servicio simple pero fundamental para la integridad de los datos financieros y comerciales. Actúa como una salvaguarda para evitar que un administrador elimine un plan que todavía esté siendo utilizado o ofrecido a los usuarios, obligando a desactivarlo primero antes de permitir su borrado definitivo.
class PlanLifecycleService
{
    public function delete(Plan $plan): void
    {
        if ($plan->status !== PlanStatus::Inactive) {
            throw ValidationException::withMessages([
                'status' => 'Solo se pueden eliminar planes en estado inactivo.',
            ]);
        }

        $plan->delete();
    }
}
