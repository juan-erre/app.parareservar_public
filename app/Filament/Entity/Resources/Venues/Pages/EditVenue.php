<?php

namespace App\Filament\Entity\Resources\Venues\Pages;

use App\Filament\Entity\Resources\Venues\VenueResource;
use App\Models\Venue;
use App\Services\VenueService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Enums\ActiveStatus;
use Filament\Notifications\Notification;

class EditVenue extends EditRecord
{
    protected static string $resource = VenueResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        /** @var Venue $record */
        return app(VenueService::class)->update($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->before(function (DeleteAction $action, Venue $record): void {
                    if ($record->status === ActiveStatus::Active) {
                        Notification::make()
                            ->title('No se puede eliminar la sede')
                            ->body('La sede está activa. Cámbiala a inactiva antes de eliminarla.')
                            ->danger()
                            ->send();

                        $action->halt();
                    }
                })
                ->action(function (Venue $record): void {
                    app(\App\Services\VenueService::class)->delete($record);

                    $this->redirect(static::getResource()::getUrl('index'));
                })
                ->hidden(fn (Venue $record): bool => $record->trashed()),
        ];
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        abort_if($this->getRecord()->trashed(), 404);
    }
}
