<?php

namespace App\Filament\Entity\Resources\Activities\Pages;

use App\Filament\Entity\Resources\Activities\ActivityResource;
use App\Services\ActivityService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateActivity extends CreateRecord
{
    protected static string $resource = ActivityResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(ActivityService::class)->create($data);
        } catch (ValidationException $exception) {
            if (array_key_exists('activities', $exception->errors())) {
                Notification::make()
                    ->warning()
                    ->title('Límite de actividades alcanzado')
                    ->body(
                        'Has alcanzado el número máximo de actividades permitido por tu plan. '
                        . 'Actualiza tu suscripción para poder crear más actividades.',
                    )
                    ->persistent()
                    ->send();
            }

            throw $exception;
        }
    }
}
