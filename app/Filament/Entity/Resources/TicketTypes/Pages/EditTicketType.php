<?php

namespace App\Filament\Entity\Resources\TicketTypes\Pages;

use App\Enums\ActiveStatus;
use App\Filament\Entity\Resources\TicketTypes\TicketTypeResource;
use App\Models\SessionTicketType;
use App\Models\TicketType;
use App\Services\TicketTypeService;
use App\Tenancy\TenantContext;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTicketType extends EditRecord
{
    protected static string $resource = TicketTypeResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var TicketType $record */
        return app(TicketTypeService::class)->update($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->label('Eliminar tipo de entrada')
                ->visible(function (): bool {
                    /** @var TicketType $record */
                    $record = $this->record;

                    $isInactive = $record->status === ActiveStatus::Inactive
                        || $record->status === ActiveStatus::Inactive->value;

                    $hasAssociations = SessionTicketType::withTrashed()
                        ->where('ticket_type_id', $record->id)
                        ->exists();

                    return $isInactive && ! $hasAssociations;
                })
                ->using(function (TicketType $record): void {
                    app(TicketTypeService::class)->delete($record);
                }),
        ];
    }
}