<?php

namespace App\Filament\Entity\Resources\Entities\Pages;

use App\Filament\Entity\Resources\Entities\EntityResource;
use App\Models\User;
use App\Services\UpdateEntityService;
use App\Tenancy\TenantContext;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditEntity extends EditRecord
{
    protected static string $resource = EntityResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        $tenantContext = app(TenantContext::class);

        abort_unless($tenantContext->has(), 403);

        abort_unless(
            (int) $key === $tenantContext->id(),
            404,
        );

        return EntityResource::getEloquentQuery()
            ->whereKey($key)
            ->firstOrFail();
    }

    protected function authorizeAccess(): void
    {
        $tenantContext = app(TenantContext::class);
        $actor = auth()->user();

        abort_unless($tenantContext->has(), 403);

        // El administrador de plataforma solo puede consultar.
        abort_if(
            $actor instanceof User && $actor->is_platform_admin,
            403,
        );

        abort_unless(
            $actor instanceof User
                && $actor->can(
                    'update-entity-profile',
                    $this->getRecord(),
                ),
            403,
        );
    }

    // No permite editar estos datos.
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset(
            $data['name'],
            $data['legal_name'],
            $data['tax_id'],
            $data['contact_person'],
            $data['notes'],
            $data['status'],
            $data['owner_user_id'],
            $data['subscription_plan_id'],
            $data['subscription_status'],
            $data['block_entity'],
        );

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        $actor = auth()->user();

        abort_if(
            $actor instanceof User && $actor->is_platform_admin,
            403,
        );

        unset(
            $data['name'],
            $data['legal_name'],
            $data['tax_id'],
            $data['contact_person'],
            $data['notes'],
            $data['status'],
            $data['owner_user_id'],
            $data['subscription_plan_id'],
            $data['subscription_status'],
            $data['block_entity'],
        );

        return app(UpdateEntityService::class)->update(
            $record,
            $data,
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return EntityResource::getUrl('view', [
            'record' => $this->getRecord(),
        ]);
    }
}
