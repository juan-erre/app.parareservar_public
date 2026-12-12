<?php

namespace App\Filament\Platform\Resources\Users\Pages;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Filament\Platform\Resources\Users\UserResource;
use App\Models\Entity;
use App\Models\EntityUser;
use App\Models\User;
use App\Notifications\EntityRoleAssignedNotification;
use App\Services\EntityMemberService;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected ?int $roleEntityId = null;

    protected ?string $newEntityRole = null;

    protected ?string $previousEntityRole = null;

    protected ?string $roleEntityName = null;

    /**
     * Comprueba si el usuario autenticado está editando su propia cuenta
     * y es owner de alguna entidad.
     */
    protected function isEditingOwnOwnerAccount(User $record): bool
    {
        $authenticatedUser = auth()->user();

        return $authenticatedUser instanceof User
            && $authenticatedUser->is($record)
            && (auth()->user()?->can('isOwner', $record) ?? false);
    }

    /**
     * Limita los campos editables por un owner en su propia cuenta.
     */
    protected function restrictOwnerEditableFields(
        array $data,
        User $record,
    ): array {
        if (! $this->isEditingOwnOwnerAccount($record)) {
            return $data;
        }

        $allowedFields = [
            'photo',
            'phone',
            'locale',
            'password',
        ];

        return array_intersect_key(
            $data,
            array_flip($allowedFields),
        );
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record instanceof User) {
            $data = $this->restrictOwnerEditableFields(
                $data,
                $this->record,
            );
        }

        $data = \App\Support\UserStatusRules::preventManualInactive(
            $data,
            $this->record instanceof User ? $this->record : null,
        );

        $this->roleEntityId = filled($data['entity_id'] ?? null)
            ? (int) $data['entity_id']
            : null;

        $this->newEntityRole = filled($data['role'] ?? null)
            ? (string) $data['role']
            : null;

        // Estos campos no pertenecen a la tabla users.
        unset(
            $data['entity_id'],
            $data['role'],
            $data['password_confirmation'],
            $data['is_platform_admin'],
        );

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        if (! $record instanceof User) {
            throw new \LogicException('El registro no es un usuario.');
        }

        if ($record->is_platform_admin === true) {
            abort(403, 'No se puede editar una cuenta de administrador de plataforma.');
        }

        if (
            $this->roleEntityId !== null
            && (auth()->user()?->can('isOwner', $record) ?? false)
        ) {
            Notification::make()
                ->title('No se puede cambiar el rol')
                ->body(
                    'Este usuario es propietario de una entidad. '
                    . 'Puedes editar sus datos personales, pero no modificar su rol.',
                )
                ->danger()
                ->persistent()
                ->send();

            throw ValidationException::withMessages([
                'role' => 'No puedes modificar el rol de un usuario propietario de una entidad.',
            ]);
        }

        $oldPhoto = $record->photo;

        // Reiniciar los datos de comparación.
        $this->previousEntityRole = null;
        $this->roleEntityName = null;

        $updatedRecord = DB::transaction(function () use (
            $record,
            $data,
        ): User {
            $previousStatus = $record->status;

            $record->fill($data);
            $record->save();

            if (
                $previousStatus !== UserStatus::Blocked
                && $record->status === UserStatus::Blocked
            ) {
                app(\App\Services\BlockUserService::class)
                    ->execute($record);
            }

            if ($this->roleEntityId === null) {
                return $record->refresh();
            }

            if ($this->newEntityRole === null) {
                throw ValidationException::withMessages([
                    'role' => 'Debes seleccionar el nuevo rol.',
                ]);
            }

            $roleName = RoleName::tryFrom($this->newEntityRole);

            if (
                $roleName === null
                || $roleName === RoleName::Owner
            ) {
                throw ValidationException::withMessages([
                    'role' => 'No puedes asignar el rol Propietario desde la edición.',
                ]);
            }

            $membership = EntityUser::query()
                ->where('user_id', $record->id)
                ->where('entity_id', $this->roleEntityId)
                ->first();

            if ($membership === null) {
                throw ValidationException::withMessages([
                    'entity_id' => 'El usuario no pertenece a la entidad seleccionada.',
                ]);
            }

            $entity = Entity::query()
                ->findOrFail($this->roleEntityId);

            $actor = auth()->user();

            if (! $actor instanceof User) {
                abort(403);
            }

            // Obtener el rol anterior dentro de esta entidad.
            $this->previousEntityRole = DB::table('model_has_roles')
                ->join(
                    'roles',
                    'roles.id',
                    '=',
                    'model_has_roles.role_id',
                )
                ->where('model_has_roles.team_id', $entity->id)
                ->where('model_has_roles.model_id', $record->id)
                ->where(
                    'model_has_roles.model_type',
                    $record->getMorphClass(),
                )
                ->where('roles.guard_name', 'web')
                ->value('roles.name');

            $this->roleEntityName = $entity->name;

            app(EntityMemberService::class)->update(
                $membership,
                ['role' => $roleName->value],
                $actor,
            );

            return $record->refresh();
        });

        $newPhoto = $updatedRecord->photo;

        $defaultPhoto = 'imagenes/perfiles/perfil_default.webp';

        if (
            filled($oldPhoto)
            && $oldPhoto !== $newPhoto
            && $oldPhoto !== $defaultPhoto
        ) {
            Storage::disk('public')->delete($oldPhoto);
        }

        // Notificar únicamente si el rol realmente ha cambiado.
        if (
            $this->roleEntityId !== null
            && $this->newEntityRole !== null
            && $this->roleEntityName !== null
            && $this->previousEntityRole !== $this->newEntityRole
        ) {
            $updatedRecord->notify(
                new EntityRoleAssignedNotification(
                    entityName: $this->roleEntityName,
                    role: $this->newEntityRole,
                    previousRole: $this->previousEntityRole,
                ),
            );
        }

        return $updatedRecord;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
