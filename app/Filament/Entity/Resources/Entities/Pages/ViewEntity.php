<?php

namespace App\Filament\Entity\Resources\Entities\Pages;

use App\Filament\Entity\Resources\Entities\EntityResource;
use App\Tenancy\TenantContext;
use Filament\Support\Icons\Heroicon;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Database\Eloquent\Model;

class ViewEntity extends ViewRecord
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

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('editEntity')
                ->label('Editar')
                ->icon(Heroicon::PencilSquare)
                ->url(fn (): string => EntityResource::getUrl('edit', [
                    'record' => $this->getRecord(),
                ]))
                ->visible(fn (): bool => EntityResource::canEdit(
                    $this->getRecord(),
                )),
        ];
    }

    protected function authorizeAccess(): void
    {
        abort_unless(
            EntityResource::canView($this->getRecord()),
            403,
        );
    }

}