<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\Entity;
use App\Models\EntityUser;
use App\Models\User;
use App\Notifications\AccountActivationNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EntityMemberService
{
    public function paginate(
        Entity $entity,
        ?string $status = null,
    ): LengthAwarePaginator {
        return EntityUser::query()
            ->with('user')
            ->where('entity_id', $entity->id)
            ->when(
                $status !== null,
                fn ($query) => $query->where('status', $status),
            )
            ->orderBy('id')
            ->paginate();
    }

    public function findMembership(
        Entity $entity,
        User $user,
    ): EntityUser {
        return EntityUser::query()
            ->with('user')
            ->where('entity_id', $entity->id)
            ->where('user_id', $user->id)
            ->firstOrFail();
    }

    public function userHasRole(
        User $user,
        int|string $entityId,
        RoleName $roleName,
    ): bool {
        return DB::table('model_has_roles')
            ->join(
                'roles',
                'roles.id',
                '=',
                'model_has_roles.role_id',
            )
            ->where('roles.name', $roleName->value)
            ->where('roles.guard_name', 'web')
            ->where('model_has_roles.team_id', $entityId)
            ->where('model_has_roles.model_id', $user->id)
            ->where(
                'model_has_roles.model_type',
                $user->getMorphClass(),
            )
            ->exists();
    }


    public function create(
        Entity $entity,
        array $data,
        User $actor,
    ): EntityUser {
        if (! $actor->is_platform_admin) {
            throw new AuthorizationException(
                'Solo un administrador de plataforma puede crear membresías directamente.',
            );
        }

        return DB::transaction(function () use (
            $entity,
            $data,
            $actor,
        ): EntityUser {
            $roleName = RoleName::from($data['role']);

            $this->validateOrdinaryRole($roleName);

            if (isset($data['new_user'])) {
                $userData = $data['new_user'];

                /** @var User $user */
                $user = new User();

                $user->forceFill([
                    'first_name' => $userData['first_name'],
                    'last_name' => $userData['last_name'],
                    'email' => $userData['email'],
                    'password' => $userData['password'],
                    'phone' => $userData['phone'] ?? null,
                    'status' => UserStatus::Inactive,
                    'is_platform_admin' => false,
                    'email_verified_at' => null,
                    'login_verification_at' => null,
                ])->save();

                DB::afterCommit(static function () use ($user): void {
                    app(SafeNotificationSender::class)->sendTo(
                        $user,
                        new AccountActivationNotification(),
                        'entity_member.account_activation',
                        ['user_id' => $user->getKey()],
                    );
                });
            } else {
                /** @var User $user */
                $user = User::query()->findOrFail($data['user_id']);

                if ($user->is_platform_admin) {
                    throw ValidationException::withMessages([
                        'user_id' => 'No se puede añadir una cuenta de administrador de plataforma como miembro.',
                    ]);
                }

                if (
                    EntityUser::query()
                        ->where('entity_id', $entity->id)
                        ->where('user_id', $user->id)
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'user_id' => 'El usuario ya pertenece a esta entidad.',
                    ]);
                }
            }

            $role = $this->findRole($entity, $roleName);

            $membership = EntityUser::query()->create([
                'entity_id' => $entity->id,
                'user_id' => $user->id,
                'status' => $data['status'] ?? ActiveStatus::Active,
            ]);

            $this->syncRole($entity, $user, $role);

            return $membership->refresh()->load('user');
        });
    }


    public function update(
        EntityUser $membership,
        array $data,
        User $actor,
    ): EntityUser {
        return DB::transaction(function () use (
            $membership,
            $data,
            $actor,
        ): EntityUser {
            /** @var EntityUser $membership */
            $membership = EntityUser::query()
                ->lockForUpdate()
                ->findOrFail($membership->getKey());

            $membership->load('entity', 'user');

            $entity = $membership->entity;
            $target = $membership->user;

            if ($target->is_platform_admin === true) {
                throw new AuthorizationException(
                    'No se puede modificar la membresía de un administrador de plataforma.',
                );
            }

            $targetIsOwner = $this->isOwnerOfEntity($entity, $target);

            if (
                $targetIsOwner
                && (
                    array_key_exists('role', $data)
                    || array_key_exists('status', $data)
                )
            ) {
                throw ValidationException::withMessages([
                    array_key_exists('role', $data) ? 'role' : 'status'
                        => 'No se puede modificar la membresía del propietario mientras exista la entidad.',
                ]);
            }

            $targetIsAdmin = $this->userHasRole(
                $target,
                $entity->id,
                RoleName::Admin,
            );

           if (
                $targetIsAdmin
                && ! $actor->is_platform_admin
                && ! $this->userHasRole(
                    $actor,
                    $entity->id,
                    RoleName::Owner,
                )
                && array_key_exists('status', $data)
            ) {
                throw new AuthorizationException(
                    'Solo el propietario de la entidad o un administrador de plataforma puede cambiar el estado de la membresía de un administrador.',
                );
            }

            if (
                $targetIsAdmin
                && ! $actor->is_platform_admin
                && array_key_exists('role', $data)
                && ! $this->userHasRole(
                    $actor,
                    $entity->id,
                    RoleName::Owner,
                )
            ) {
                throw new AuthorizationException(
                    'Solo el propietario o un administrador de plataforma puede modificar el rol de un administrador.',
                );
            }

            if (array_key_exists('status', $data)) {
                $membership->status = ActiveStatus::from(
                    $data['status'],
                );
            }

            if (array_key_exists('role', $data)) {
                $roleName = RoleName::from($data['role']);

                $this->validateOrdinaryRole($roleName);

                if (
                    $roleName === RoleName::Admin
                    && ! $actor->is_platform_admin
                    && ! $this->userHasRole(
                        $actor,
                        $entity->id,
                        RoleName::Owner,
                    )
                ) {
                    throw new AuthorizationException(
                        'Solo el propietario o un administrador de plataforma puede asignar el rol administrador.',
                    );
                }

                $role = $this->findRole($entity, $roleName);

                $this->syncRole($entity, $target, $role);
            }

            $membership->save();

            return $membership->refresh()->load('user');
        });
    }

    public function remove(
        EntityUser $membership,
        User $actor,
    ): void {
        DB::transaction(function () use ($membership, $actor): void {
            /** @var EntityUser $membership */
            $membership = EntityUser::query()
                ->lockForUpdate()
                ->findOrFail($membership->getKey());

            $membership->load('entity', 'user');

            $entity = $membership->entity;
            $target = $membership->user;

            if ($target->is_platform_admin === true) {
                throw new AuthorizationException(
                    'No se puede eliminar la membresía de un administrador de plataforma.',
                );
            }

            $this->assertCanManageMembers($actor, $entity);

            if ($this->isOwnerOfEntity($entity, $target)) {
                throw new AuthorizationException(
                    'No se puede desvincular al propietario mientras exista la entidad.',
                );
            }

            $this->assertCanManageMembers($actor, $entity);

            $targetIsAdmin = $this->userHasRole(
                $target,
                $entity->id,
                RoleName::Admin,
            );

            if (
                $targetIsAdmin
                && ! $actor->is_platform_admin
                && ! $this->userHasRole(
                    $actor,
                    $entity->id,
                    RoleName::Owner,
                )
            ) {
                throw new AuthorizationException(
                    'Solo el propietario o un administrador de plataforma puede desvincular a un administrador.',
                );
            }

            // Eliminar solo las asignaciones de roles de esta entidad.
            DB::table('model_has_roles')
                ->where('team_id', $entity->id)
                ->where('model_id', $target->getKey())
                ->where('model_type', $target->getMorphClass())
                ->delete();

            $membership->delete();

            $target->unsetRelation('roles');
            $target->unsetRelation('permissions');

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();
        });
    }

    private function assertCanManageMembers(
        User $actor,
        Entity $entity,
    ): void {
        if ($actor->is_platform_admin) {
            return;
        }

        $isOwner = $this->userHasRole(
            $actor,
            $entity->id,
            RoleName::Owner,
        );

        $isAdmin = $this->userHasRole(
            $actor,
            $entity->id,
            RoleName::Admin,
        );

        if (! $isOwner && ! $isAdmin) {
            throw new AuthorizationException(
                'Solo el propietario, un administrador de la entidad o un administrador de plataforma puede gestionar miembros.',
            );
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();

        try {
            $registrar->setPermissionsTeamId($entity->id);

            $actor->unsetRelation('roles');
            $actor->unsetRelation('permissions');

            if (! $actor->can(PermissionName::UsersManage->value)) {
                throw new AuthorizationException(
                    'No tienes permiso para gestionar miembros de esta entidad.',
                );
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);

            $actor->unsetRelation('roles');
            $actor->unsetRelation('permissions');

            $registrar->forgetCachedPermissions();
        }
    }

    private function findRole(
        Entity $entity,
        RoleName $roleName,
    ): Role {
        return app(EntityRoleProvisioner::class)->ensure(
            $entity,
            $roleName,
        );
    }

    private function syncRole(
        Entity $entity,
        User $user,
        Role $role,
    ): void {
        app(AssignEntityRole::class)->handle(
            $user,
            $entity,
            $role,
        );
    }

    private function validateOrdinaryRole(
        RoleName $roleName,
    ): void {
        if ($roleName === RoleName::Owner) {
            throw ValidationException::withMessages([
                'role' => 'El rol Propietario solo puede asignarse al crear una entidad.',
            ]);
        }
    }

    private function isOwnerOfEntity(
        Entity $entity,
        User $user,
    ): bool {
        return $this->userHasRole(
            $user,
            $entity->id,
            RoleName::Owner,
        );
    }
}
