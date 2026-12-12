<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\EntityUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

final class EntityNotificationRecipientService
{
    /**
     * Obtiene los miembros activos que pueden consultar
     * información financiera de esta entidad.
     *
     * @return Collection<int, User>
     */
    public function recipients(Entity $entity): Collection
    {
        $memberships = EntityUser::query()
            ->with('user')
            ->where('entity_id', $entity->getKey())
            ->where('status', ActiveStatus::Active->value)
            ->get();

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        $recipients = collect();

        try {
            // Los permisos deben evaluarse dentro de esta entidad.
            $registrar->setPermissionsTeamId($entity->getKey());
            $registrar->forgetCachedPermissions();

            foreach ($memberships as $membership) {
                $user = $membership->user;

                if (! $user instanceof User) {
                    continue;
                }

                if ($user->is_platform_admin) {
                    continue;
                }

                // Evitar reutilizar relaciones de permisos cargadas
                // previamente bajo el contexto de otro equipo.
                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');

                $canViewBilling = $user->can(
                    PermissionName::BillingView->value,
                );

                $canManageBilling = $user->can(
                    PermissionName::BillingManage->value,
                );

                if ($canViewBilling || $canManageBilling) {
                    $recipients->push($user);
                }

                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }

        return new Collection($recipients->all());
    }

    /**
     * Obtiene los propietarios y administradores activos de la entidad.
     *
     * @return Collection<int, User>
     */
    public function invitationAcceptedRecipients(Entity $entity): Collection
    {
        return $this->recipientsForRoles($entity, [
            RoleName::Owner,
            RoleName::Admin,
        ]);
    }

    /**
     * Obtiene los propietarios, administradores y managers activos
     * de la entidad. Los miembros con rol Staff quedan excluidos.
     *
     * @return Collection<int, User>
     */
    public function reservationCompletedRecipients(Entity $entity): Collection
    {
        return $this->recipientsForRoles($entity, [
            RoleName::Owner,
            RoleName::Admin,
            RoleName::Manager,
        ]);
    }

    /**
     * Resuelve los destinatarios mediante las asignaciones de roles
     * del equipo correspondiente, sin depender de permisos financieros.
     *
     * @param  list<RoleName>  $roles
     * @return Collection<int, User>
     */
    private function recipientsForRoles(
        Entity $entity,
        array $roles,
    ): Collection {
        $memberships = EntityUser::query()
            ->with('user')
            ->where('entity_id', $entity->getKey())
            ->where('status', ActiveStatus::Active->value)
            ->get();

        $users = $memberships
            ->map(fn (EntityUser $membership) => $membership->user)
            ->filter(
                fn ($user): bool => $user instanceof User
                    && ! $user->is_platform_admin,
            )
            ->unique(fn (User $user) => (string) $user->getKey())
            ->values();

        if ($users->isEmpty()) {
            return new Collection();
        }

        $userIds = $users
            ->map(fn (User $user) => $user->getKey())
            ->all();

        $roleUserIds = DB::table('model_has_roles')
            ->join(
                'roles',
                'roles.id',
                '=',
                'model_has_roles.role_id',
            )
            ->where('model_has_roles.team_id', $entity->getKey())
            ->where('model_has_roles.model_type', (new User())->getMorphClass())
            ->whereIn('model_has_roles.model_id', $userIds)
            ->where('roles.guard_name', 'web')
            ->whereIn(
                'roles.name',
                array_map(
                    fn (RoleName $role): string => $role->value,
                    $roles,
                ),
            )
            ->distinct()
            ->pluck('model_has_roles.model_id')
            ->map(fn ($id): string => (string) $id)
            ->flip();

        return new Collection(
            $users
                ->filter(
                    fn (User $user): bool => $roleUserIds->has(
                        (string) $user->getKey(),
                    ),
                )
                ->values()
                ->all(),
        );
    }
}
