<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers\Pages;

use App\Filament\Platform\Resources\PlanCommissionTiers\PlanCommissionTierResource;
use App\Models\PlanCommissionTier;
use App\Services\PlanCommissionTierService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditPlanCommissionTier extends EditRecord
{
    protected static string $resource = PlanCommissionTierResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        /** @var PlanCommissionTier $record */
        unset($data['plan_id']);

        try {
            return app(PlanCommissionTierService::class)->update(
                $record,
                $data,
            );
        } catch (ValidationException $exception) {
            $this->handleCommissionTierValidationException($exception);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->using(function (PlanCommissionTier $record): bool {
                    app(PlanCommissionTierService::class)->delete($record);

                    return true;
                }),
        ];
    }

    protected function handleCommissionTierValidationException(
        ValidationException $exception,
    ): never {
        Notification::make()
            ->title('No se puede guardar el tramo')
            ->body(
                collect($exception->errors())
                    ->flatten()
                    ->implode("\n")
            )
            ->danger()
            ->persistent()
            ->send();

        throw $exception;
    }
}
