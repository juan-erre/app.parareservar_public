<?php

namespace App\Filament\Platform\Resources\Buyers\Pages;

use App\Filament\Platform\Resources\Buyers\BuyerResource;
use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Enums\UserStatus;

class EditBuyer extends EditRecord
{
    protected static string $resource = BuyerResource::class;

    // Actualizacion
    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        if (! $record instanceof User) {
            throw new \LogicException(
                'El registro no es un usuario.'
            );
        }

        if ($record->is_platform_admin === true) {
            abort(403, 'No se puede editar una cuenta de administrador de plataforma.');
        }

        $oldPhoto = $record->photo;
        $previousStatus = $record->status;

        $updatedRecord = \Illuminate\Support\Facades\DB::transaction(
            function () use ($record, $data, $previousStatus): User {
                $record->fill($data);
                $record->save();
                
                if (
                    $previousStatus !== UserStatus::Blocked
                    && $record->status === UserStatus::Blocked
                ) {
                    app(\App\Services\BlockUserService::class)
                        ->execute($record);
                }

                return $record->refresh();
            }
        );

        $newPhoto = $updatedRecord->photo;

        $defaultPhoto = 'imagenes/perfiles/perfil_default.webp';

        if (
            filled($oldPhoto)
            && $oldPhoto !== $newPhoto
            && $oldPhoto !== $defaultPhoto
        ) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return $updatedRecord;
    }

    // Para las acciones de cabecera
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    // Para editar datos
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return \App\Support\UserStatusRules::preventManualInactive(
            $data,
            $this->record instanceof User ? $this->record : null,
        );
    }
}
