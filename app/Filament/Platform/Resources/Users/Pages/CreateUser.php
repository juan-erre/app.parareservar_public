<?php

namespace App\Filament\Platform\Resources\Users\Pages;

use App\Enums\UserStatus;
use App\Filament\Platform\Resources\Users\UserResource;
use App\Models\Entity;
use App\Models\User;
use App\Notifications\AccountActivationNotification;
use App\Notifications\EntityRoleAssignedNotification;
use App\Services\CreateOrRestoreUserService;
use App\Services\EntityMemberService;
use App\Support\UserStatusRules;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateUser extends CreateRecord
{
    protected bool $restoredAccount = false;

    protected static string $resource = UserResource::class;

    protected ?int $entityId = null;

    protected ?string $role = null;

    protected ?string $entityName = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->entityId = filled($data['entity_id'] ?? null)
            ? (int) $data['entity_id']
            : null;

        $this->role = $data['role'] ?? null;

        unset(
            $data['entity_id'],
            $data['role'],
            $data['password_confirmation'],
            $data['is_platform_admin'],
        );

        return UserStatusRules::forceInactiveOnCreate($data);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->is_platform_admin) {
            throw new AuthorizationException();
        }

        return DB::transaction(function () use ($data, $actor): User {
            $result = app(CreateOrRestoreUserService::class)->execute($data);

            /** @var User $user */
            $user = $result['user'];

            $this->restoredAccount = $result['restored'];

            if ($this->entityId !== null) {
                $entity = Entity::query()->findOrFail($this->entityId);

                if ($this->role === null) {
                    throw ValidationException::withMessages([
                        'role' => 'Debes seleccionar un rol para la entidad.',
                    ]);
                }

                app(EntityMemberService::class)->create(
                    $entity,
                    [
                        'user_id' => $user->id,
                        'role' => $this->role,
                    ],
                    $actor,
                );

                $this->entityName = $entity->name;
            }

            return $user;
        });
    }

    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->record;

        if ($user->status !== UserStatus::Blocked) {
            $user->notify(new AccountActivationNotification());
        }

        /*
         * Notificar la asignación del rol únicamente cuando:
         * - Se ha creado una cuenta nueva.
         * - Se ha seleccionado una entidad.
         * - Se ha asignado un rol.
         *
         * Las cuentas recuperadas no reciben este correo
         * para evitar notificaciones duplicadas.
         */
        if (
            ! $this->restoredAccount
            && $this->entityId !== null
            && $this->role !== null
            && $this->entityName !== null
        ) {
            $user->notify(
                new EntityRoleAssignedNotification(
                    entityName: $this->entityName,
                    role: $this->role,
                ),
            );
        }

        if ($this->restoredAccount) {
            Notification::make()
                ->title('Cuenta recuperada')
                ->body(
                    $user->status === UserStatus::Blocked
                        ? 'La cuenta se ha recuperado, pero continúa bloqueada globalmente.'
                        : 'Se ha recuperado la cuenta existente. Debe verificarse el correo antes de iniciar sesión.',
                )
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title('Usuario creado')
            ->body('Se ha creado la cuenta y se ha enviado el correo de verificación.')
            ->success()
            ->send();
    }
}
