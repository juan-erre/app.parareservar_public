<?php

namespace App\Support;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Validation\ValidationException;

// Es una clase de utilidad limpia y reutilizable que centraliza validaciones de lógica de dominio, protegiendo los estados críticos de las cuentas para que los cambios de ciclo de vida (como pasar a inactivo o nacer activo) sigan estrictamente los flujos automatizados de la aplicación.
class UserStatusRules
{
    /*
     * Impide asignar manualmente el estado Inactive.
     */
    public static function preventManualInactive(
        array $data,
        ?User $record = null,
    ): array {
        $requestedStatus = $data['status'] ?? null;

        if (
            $requestedStatus === UserStatus::Inactive->value
            && $record?->status !== UserStatus::Inactive
        ) {
            throw ValidationException::withMessages([
                'status' => 'El estado Inactivo se asigna automáticamente y no puede seleccionarse manualmente.',
            ]);
        }

        return $data;
    }

    /**
     * Impide crear usuarios manualmente como bloqueados.
     */
    public static function forceInactiveOnCreate(array $data): array
    {
        $data['status'] = UserStatus::Inactive->value;

        return $data;
    }
}

/// Fichero para la validación compartida para los estados