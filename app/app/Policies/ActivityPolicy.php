<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;
use App\Tenancy\TenantContext;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('activities.view');
    }

    public function view(User $user, Activity $activity): bool
    {
        return $this->belongsToCurrentTenant($activity)
            && $user->can('activities.view');
    }

    public function create(User $user): bool
    {
        return $user->can('activities.create');
    }

    public function update(User $user, Activity $activity): bool
    {
        return $this->belongsToCurrentTenant($activity)
            && $user->can('activities.update');
    }

    public function delete(User $user, Activity $activity): bool
    {
        return $this->belongsToCurrentTenant($activity)
            && $user->can('activities.delete');
    }

    private function belongsToCurrentTenant(Activity $activity): bool
    {
        return $activity->entity_id === app(TenantContext::class)->id();
    }
}

/// Hay aquí una separación intencionada:
    /// TenantContext  ↓ ¿de qué entidad estamos hablando?
    /// Spatie  ↓ ¿qué puede hacer este usuario?
    /// Policy  ↓ ¿puede hacerlo con ESTE recurso?
/// Esto evita confiar en uno solo de los mecanismos. Laravel utiliza Policies precisamente para encapsular autorización sobre recursos concretos.
/// Laravel moderno puede descubrir Policies automáticamente siguiendo sus convenciones, así que no necesitamos necesariamente registrar manualmente ActivityPolicy en un provider. La documentación de estructura actual coloca estas clases en app/Policies.