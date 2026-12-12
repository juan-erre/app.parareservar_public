<?php

namespace App\Http\Middleware;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Services\AccessibleEntityService;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetFilamentEntityContext
{
    public const SESSION_KEY = 'filament.entity.active_entity_id';

    private const USER_SESSION_KEY = 'filament.entity.active_user_id';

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
            $request->session()->forget([
                self::SESSION_KEY,
                self::USER_SESSION_KEY,
            ]);

            $this->permissionRegistrar->setPermissionsTeamId(null);
            $this->permissionRegistrar->forgetCachedPermissions();
            $this->tenantContext->clear();

            return $next($request);
        }

        // Detectar un cambio de usuario antes de validar la entidad.
        $previousUserId = $request->session()->get(
            self::USER_SESSION_KEY,
        );

        if (
            $previousUserId === null
            || (int) $previousUserId !== (int) $user->getKey()
        ) {
            /*
             * El platform_admin llega desde el panel de plataforma
             * con una entidad que ya ha seleccionado.
             *
             * En su primera petición al panel entity todavía no existe
             * USER_SESSION_KEY, por lo que debemos conservar esa selección.
             *
             * Si ya había otro usuario asociado a la sesión, sí se limpia.
             */
            if (
                ! $user->is_platform_admin
                || $previousUserId !== null
            ) {
                $request->session()->forget(self::SESSION_KEY);
            }

            $request->session()->put(
                self::USER_SESSION_KEY,
                $user->getKey(),
            );
        }

        // El selector puede mostrarse sin una entidad activa.
        if ($request->routeIs('filament.entity.pages.select-entity')) {
            $this->tenantContext->clear();

            $this->permissionRegistrar->setPermissionsTeamId(null);
            $this->permissionRegistrar->forgetCachedPermissions();

            return $next($request);
        }

        if ($user->is_platform_admin) {
            $selectedEntityId = $request->session()->get(
                self::SESSION_KEY,
            );

            if ($selectedEntityId === null) {
                return redirect()->route(
                    'filament.platform.pages.select-entity',
                );
            }

            // El administrador solo puede entrar en entidades activas.
            $entity = Entity::query()
                ->where(
                    'status',
                    EntityStatus::Active->value,
                )
                ->find($selectedEntityId);

            if ($entity === null) {
                $request->session()->forget(self::SESSION_KEY);

                return redirect()->route(
                    'filament.platform.pages.select-entity',
                );
            }
        } else {
            $entities = $this->accessibleEntities
                ->queryFor($user)
                ->get();

            if ($entities->isEmpty()) {
                $request->session()->forget(self::SESSION_KEY);

                abort(
                    403,
                    'The user does not have access to any active entity.',
                );
            }

            $selectedEntityId = $request->session()->get(
                self::SESSION_KEY,
            );

            $entity = $selectedEntityId === null
                ? null
                : $entities->firstWhere(
                    'id',
                    (int) $selectedEntityId,
                );

            // Descartar una selección que ya no sea válida.
            if ($selectedEntityId !== null && $entity === null) {
                $request->session()->forget(self::SESSION_KEY);
            }

            if ($entity === null) {
                if ($entities->count() === 1) {
                    $entity = $entities->first();

                    $request->session()->put(
                        self::SESSION_KEY,
                        $entity->getKey(),
                    );
                } else {
                    return redirect()->route(
                        'filament.entity.pages.select-entity',
                    );
                }
            }
        }

        $this->tenantContext->set($entity);

        /*
         * Los usuarios normales utilizan los permisos de Spatie
         * correspondientes a la entidad activa.
         *
         * El platform_admin no recibe permisos de equipo: su acceso
         * de consulta se resolverá mediante la autorización específica
         * del panel entity.
         */
        $this->permissionRegistrar->setPermissionsTeamId(
            $user->is_platform_admin
                ? null
                : $entity->getKey(),
        );

        $this->permissionRegistrar->forgetCachedPermissions();

        // Las relaciones pueden contener roles de otro equipo.
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        try {
            return $next($request);
        } finally {
            $cleanup = function () use ($user): void {
                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');

                $this->permissionRegistrar->setPermissionsTeamId(null);
                $this->permissionRegistrar->forgetCachedPermissions();

                $this->tenantContext->clear();
            };

            /*
             * En las peticiones Livewire persistimos la limpieza
             * hasta que termine la petición.
             */
            if ($request->hasHeader('X-Livewire')) {
                app()->terminating($cleanup);
            } else {
                $cleanup();
            }
        }
    }
}
