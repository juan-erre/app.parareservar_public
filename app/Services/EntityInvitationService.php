<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\EntityStatus;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\Entity;
use App\Models\EntityInvitation;
use App\Models\EntityUser;
use App\Models\User;
use App\Notifications\EntityInvitationAccepted;
use App\Notifications\EntityInvitationNotification;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class EntityInvitationService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly PermissionRegistrar $permissionRegistrar,
        private readonly EntityMemberService $members,
        private readonly EntityRoleProvisioner $roleProvisioner,
        private readonly AssignEntityRole $assignEntityRole,
    ) {
    }

    public function createForTenant(
        Entity $entity,
        string $email,
        RoleName $role,
        User $actor,
    ): EntityInvitation {
        return $this->create(
            $entity,
            $email,
            $role,
            $actor,
            isTenantFlow: true,
        );
    }

    public function createForPlatform(
        Entity $entity,
        string $email,
        RoleName $role,
        User $actor,
    ): EntityInvitation {
        if (! $actor->is_platform_admin) {
            throw new AuthorizationException(
                'Solo un administrador de plataforma puede crear invitaciones desde plataforma.',
            );
        }

        return $this->create(
            $entity,
            $email,
            $role,
            $actor,
            isTenantFlow: false,
        );
    }

    private function create(
        Entity $entity,
        string $email,
        RoleName $role,
        User $actor,
        bool $isTenantFlow,
    ): EntityInvitation {
        $this->assertOrdinaryRole($role);

        $email = mb_strtolower(trim($email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'email' => 'Introduce una dirección de correo válida.',
            ]);
        }

        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);

        $invitation = DB::transaction(function () use (
            $entity,
            $email,
            $role,
            $actor,
            $tokenHash,
            $isTenantFlow,
        ): EntityInvitation {
            // Bloquear y volver a leer la entidad dentro de la transacción.
            $lockedEntity = Entity::query()
                ->whereKey($entity->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEntity->status !== EntityStatus::Active) {
                throw ValidationException::withMessages([
                    'entity' => 'La entidad no está activa y no admite nuevas invitaciones.',
                ]);
            }

            // Revalidar la autorización dentro de la transacción.
            if ($isTenantFlow) {
                $this->assertTenantActorCanManageRole(
                    $actor,
                    $lockedEntity,
                    $role,
                );
            } elseif (! $actor->is_platform_admin) {
                throw new AuthorizationException(
                    'Solo un administrador de plataforma puede crear invitaciones desde plataforma.',
                );
            }

            $existingUser = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($existingUser?->is_platform_admin) {
                throw ValidationException::withMessages([
                    'email' => 'No se puede invitar una cuenta de administrador de plataforma como miembro.',
                ]);
            }

            if (
                $existingUser !== null
                && EntityUser::query()
                    ->where('entity_id', $lockedEntity->getKey())
                    ->where('user_id', $existingUser->getKey())
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'email' => 'El usuario ya pertenece a esta entidad.',
                ]);
            }

            // Sustituir las invitaciones anteriores que sigan pendientes.
            EntityInvitation::query()
                ->where('entity_id', $lockedEntity->getKey())
                ->where('email', $email)
                ->pending()
                ->lockForUpdate()
                ->get()
                ->each(
                    fn (EntityInvitation $previous) =>
                        $previous->update([
                            'revoked_at' => now(),
                        ]),
                );

            return EntityInvitation::query()->create([
                'entity_id' => $lockedEntity->getKey(),
                'invited_by' => $actor->getKey(),
                'email' => $email,
                'role' => $role,
                'token_hash' => $tokenHash,
                'expires_at' => now()->addDays(
                    max(1, (int) config('invitations.expiry_days', 7)),
                ),
            ]);
        });

        $invitationId = $invitation->getKey();

        // Enviar el correo únicamente después del commit.
        DB::afterCommit(static function () use (
            $invitationId,
            $email,
            $plainToken,
        ): void {
            $storedInvitation = EntityInvitation::query()
                ->with(['entity', 'inviter'])
                ->find($invitationId);

            if ($storedInvitation === null) {
                return;
            }

            app(SafeNotificationSender::class)->sendTo(
                Notification::route('mail', $email),
                new EntityInvitationNotification(
                    $storedInvitation,
                    $plainToken,
                ),
                'entity_invitation.created',
                [
                    'invitation_id' => $storedInvitation->getKey(),
                    'entity_id' => $storedInvitation->entity_id,
                ],
            );
        });

        return $invitation;
    }

    public function accept(
        string $plainToken,
        User $recipient,
    ): EntityUser {
        if (trim($plainToken) === '') {
            abort(404);
        }

        $tokenHash = hash('sha256', $plainToken);

        return DB::transaction(function () use (
            $tokenHash,
            $recipient,
        ): EntityUser {
            $invitation = EntityInvitation::query()
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invitation->accepted_at !== null) {
                throw ValidationException::withMessages([
                    'invitation' => 'Esta invitación ya ha sido aceptada.',
                ]);
            }

            if ($invitation->revoked_at !== null) {
                throw ValidationException::withMessages([
                    'invitation' => 'Esta invitación ha sido revocada.',
                ]);
            }

            if (
                $invitation->expires_at === null
                || $invitation->expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'invitation' => 'Esta invitación ha caducado.',
                ]);
            }

            // Bloquear y volver a leer la cuenta evita aceptar usando
            // un estado obsoleto y serializa aceptaciones concurrentes.
            $lockedRecipient = User::query()
                ->whereKey($recipient->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRecipient->is_platform_admin) {
                throw ValidationException::withMessages([
                    'invitation' => 'Una cuenta de administrador de plataforma no puede aceptar una invitación de miembro.',
                ]);
            }

            if ($lockedRecipient->status === UserStatus::Blocked) {
                throw ValidationException::withMessages([
                    'invitation' => 'La cuenta está bloqueada y no puede aceptar invitaciones.',
                ]);
            }

            if ($lockedRecipient->status !== UserStatus::Active) {
                throw ValidationException::withMessages([
                    'invitation' => 'Debes activar tu cuenta antes de aceptar una invitación.',
                ]);
            }

            if ($lockedRecipient->email_verified_at === null) {
                throw ValidationException::withMessages([
                    'invitation' => 'Debes verificar tu correo antes de aceptar una invitación.',
                ]);
            }

            $recipientEmail = mb_strtolower(
                trim($lockedRecipient->email),
            );

            if (! hash_equals($invitation->email, $recipientEmail)) {
                throw new AuthorizationException(
                    'La invitación está dirigida a otra dirección de correo.',
                );
            }

            $entity = Entity::query()
                ->whereKey($invitation->entity_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($entity->status !== EntityStatus::Active) {
                throw ValidationException::withMessages([
                    'invitation' => 'La entidad no está disponible para aceptar invitaciones.',
                ]);
            }

            if (
                EntityUser::query()
                    ->where('entity_id', $entity->getKey())
                    ->where('user_id', $lockedRecipient->getKey())
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'invitation' => 'Ya perteneces a esta entidad.',
                ]);
            }

            $roleName = $invitation->role;

            $this->assertOrdinaryRole($roleName);

            $role = $this->roleProvisioner->ensure(
                $entity,
                $roleName,
            );

            $membership = EntityUser::query()->create([
                'entity_id' => $entity->getKey(),
                'user_id' => $lockedRecipient->getKey(),
                'status' => ActiveStatus::Active,
            ]);

            $this->assignEntityRole->handle(
                $lockedRecipient,
                $entity,
                $role,
            );

            $invitation->forceFill([
                'accepted_at' => now(),
            ])->save();

            $entityId = (int) $entity->getKey();
            $entityName = $entity->name;
            $invitationId = (int) $invitation->getKey();
            $userId = (int) $lockedRecipient->getKey();
            $userName = trim(
                ($lockedRecipient->first_name ?? '')
                . ' '
                . ($lockedRecipient->last_name ?? ''),
            );

            if ($userName === '') {
                $userName = $lockedRecipient->email;
            }

            $userEmail = $lockedRecipient->email;
            $roleValue = $roleName->value;

            // Avisar a Owner y Admin solo después de confirmar la aceptación.
            DB::afterCommit(static function () use (
                $entityId,
                $entityName,
                $invitationId,
                $userId,
                $userName,
                $userEmail,
                $roleValue,
            ): void {
                $entity = Entity::query()->find($entityId);

                if ($entity === null) {
                    return;
                }

                $notification = new EntityInvitationAccepted(
                    invitationId: $invitationId,
                    entityId: $entityId,
                    entityName: $entityName,
                    userId: $userId,
                    userName: $userName,
                    userEmail: $userEmail,
                    role: $roleValue,
                );

                app(SafeNotificationSender::class)->sendToMany(
                    app(EntityNotificationRecipientService::class)
                        ->invitationAcceptedRecipients($entity),
                    $notification,
                    'entity_invitation.accepted',
                    [
                        'invitation_id' => $invitationId,
                        'entity_id' => $entityId,
                        'user_id' => $userId,
                    ],
                );
            });

            return $membership->refresh()->load('user');
        });
    }

    public function revokeForTenant(
        Entity $entity,
        int $invitationId,
        User $actor,
    ): EntityInvitation {
        return DB::transaction(function () use (
            $entity,
            $invitationId,
            $actor,
        ): EntityInvitation {
            // Bloquear la invitación antes de comprobar su estado y permisos.
            $invitation = EntityInvitation::query()
                ->whereKey($invitationId)
                ->where('entity_id', $entity->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($invitation->accepted_at !== null) {
                throw ValidationException::withMessages([
                    'invitation' => 'No se puede revocar una invitación ya aceptada.',
                ]);
            }

            $this->assertTenantActorCanManageRole(
                $actor,
                $entity,
                $invitation->role,
            );

            if ($invitation->revoked_at === null) {
                $invitation->forceFill([
                    'revoked_at' => now(),
                ])->save();
            }

            return $invitation->refresh();
        });
    }

    public function revokeForPlatform(
        int $invitationId,
        User $actor,
    ): EntityInvitation {
        if (! $actor->is_platform_admin) {
            throw new AuthorizationException(
                'Solo un administrador de plataforma puede revocar invitaciones desde plataforma.',
            );
        }

        return $this->revoke($invitationId);
    }

    private function revoke(
        int $invitationId,
        int|string|null $entityId = null,
    ): EntityInvitation {
        return DB::transaction(function () use (
            $invitationId,
            $entityId,
        ): EntityInvitation {
            $query = EntityInvitation::query()
                ->whereKey($invitationId);

            if ($entityId !== null) {
                $query->where('entity_id', $entityId);
            }

            $invitation = $query->lockForUpdate()->firstOrFail();

            if ($invitation->accepted_at !== null) {
                throw ValidationException::withMessages([
                    'invitation' => 'No se puede revocar una invitación ya aceptada.',
                ]);
            }

            if ($invitation->revoked_at === null) {
                $invitation->forceFill([
                    'revoked_at' => now(),
                ])->save();
            }

            return $invitation->refresh();
        });
    }

    private function assertTenantActorCanManageRole(
        User $actor,
        Entity $entity,
        RoleName $role,
    ): void {
        if (
            ! $this->tenantContext->has()
            || (int) $this->tenantContext->id()
                !== (int) $entity->getKey()
        ) {
            throw new AuthorizationException(
                'No existe un contexto válido para esta entidad.',
            );
        }

        // Las operaciones de plataforma tienen su propio flujo.
        if ($actor->is_platform_admin) {
            throw new AuthorizationException(
                'Utiliza el flujo de invitaciones de plataforma.',
            );
        }

        $isOwner = $this->members->userHasRole(
            $actor,
            $entity->getKey(),
            RoleName::Owner,
        );

        $isAdmin = $this->members->userHasRole(
            $actor,
            $entity->getKey(),
            RoleName::Admin,
        );

        if (! $isOwner && ! $isAdmin) {
            throw new AuthorizationException(
                'Solo el propietario o un administrador puede gestionar invitaciones.',
            );
        }

        if ($role === RoleName::Admin && ! $isOwner) {
            throw new AuthorizationException(
                'Solo el propietario puede invitar a alguien con rol administrador.',
            );
        }

        $previousTeamId = $this->permissionRegistrar
            ->getPermissionsTeamId();

        try {
            $this->permissionRegistrar->setPermissionsTeamId(
                $entity->getKey(),
            );

            $actor->unsetRelation('roles');
            $actor->unsetRelation('permissions');

            if (! $actor->can(PermissionName::UsersManage->value)) {
                throw new AuthorizationException(
                    'No tienes permiso para gestionar invitaciones.',
                );
            }
        } finally {
            $actor->unsetRelation('roles');
            $actor->unsetRelation('permissions');

            $this->permissionRegistrar->setPermissionsTeamId(
                $previousTeamId,
            );

            $this->permissionRegistrar->forgetCachedPermissions();
        }
    }

    private function assertOrdinaryRole(RoleName $role): void
    {
        if ($role === RoleName::Owner) {
            throw ValidationException::withMessages([
                'role' => 'El rol propietario solo puede asignarse al crear una entidad.',
            ]);
        }
    }

    public function findPendingByToken(string $plainToken): EntityInvitation
    {
        if (trim($plainToken) === '') {
            abort(404);
        }

        $invitation = EntityInvitation::query()
            ->with('entity:id,name,status')
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        abort_unless(
            $invitation !== null
                && $invitation->isPending()
                && $invitation->entity !== null
                && $invitation->entity->status === EntityStatus::Active,
            404,
        );

        return $invitation;
    }
}
