<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

// Esta consulta no asigna permisos ni roles: únicamente determina a qué entidades puede acceder el usuario. Los permisos de Spatie siguen siendo responsabilidad de la autorización.
class AccessibleEntityService
{
    /**
     * Entidades activas o inactivas a las que el usuario pertenece, estando el usaurio activo .
     * No concede excepciones a platform_admin.
     */
    public function queryFor(User $user): Builder
    {
        return Entity::query()
            ->whereIn('status', [
                EntityStatus::Active->value,
                EntityStatus::Inactive->value,
            ])
            ->whereHas('users', function (Builder $query) use ($user) {
                $query
                    ->whereKey($user->getKey())
                    ->where(
                        'entity_user.status',
                        ActiveStatus::Active->value,
                    );
            })
            ->orderBy('name');
    }
}