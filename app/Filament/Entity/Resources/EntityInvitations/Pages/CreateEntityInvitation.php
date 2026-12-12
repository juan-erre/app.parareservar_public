<?php

namespace App\Filament\Entity\Resources\EntityInvitations\Pages;

use App\Enums\RoleName;
use App\Filament\Entity\Resources\EntityInvitations\EntityInvitationResource;
use App\Models\EntityInvitation;
use App\Services\EntityInvitationService;
use App\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateEntityInvitation extends CreateRecord
{
    protected static string $resource = EntityInvitationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();

        if (! $actor) {
            throw ValidationException::withMessages([
                'email' => 'Debes iniciar sesión para crear una invitación.',
            ]);
        }

        $tenantContext = app(TenantContext::class);

        if (! $tenantContext->has()) {
            throw ValidationException::withMessages([
                'email' => 'No hay una entidad activa seleccionada.',
            ]);
        }

        $entity = $tenantContext->entity();

        $role = RoleName::tryFrom($data['role'] ?? '');

        if (! $role) {
            throw ValidationException::withMessages([
                'role' => 'El rol seleccionado no es válido.',
            ]);
        }

        return app(EntityInvitationService::class)->createForTenant(
            entity: $entity,
            email: $data['email'],
            role: $role,
            actor: $actor,
        );
    }
}
