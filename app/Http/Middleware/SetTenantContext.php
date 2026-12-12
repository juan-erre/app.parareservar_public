<?php

namespace App\Http\Middleware;

use App\Models\Entity;
use App\Services\AccessibleEntityService;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;
use App\Enums\EntityStatus;

class SetTenantContext
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly PermissionRegistrar $permissionRegistrar,
        private readonly AccessibleEntityService $accessibleEntities,
    ) {
    }

    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $entity = $request->route('entity');

        if (! $entity instanceof Entity) {
            abort(404);
        }

        // Las rutas tenant de la API solo admiten entidades activas.
        // No hay bypass para platform_admin en las rutas tenant.
        if ($entity->status !== EntityStatus::Active) {
            abort(403, 'You do not have access to this entity.');
        }

        $hasAccess = $this->accessibleEntities
            ->queryFor($user)
            ->whereKey($entity->getKey())
            ->exists();

        if (! $hasAccess) {
            abort(403, 'You do not have access to this entity.');
        }

        try {
            $this->tenantContext->set($entity);

            $this->permissionRegistrar->setPermissionsTeamId(
                $entity->getKey(),
            );

            // Evita reutilizar relaciones de permisos de otro tenant.
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');

            return $next($request);
        } finally {
            try {
                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');

                $this->permissionRegistrar->setPermissionsTeamId(null);
                $this->permissionRegistrar->forgetCachedPermissions();
            } finally {
                // Garantiza que el contexto se limpie aunque falle
                // la limpieza del registro de permisos.
                $this->tenantContext->clear();
            }
        }
    }
}