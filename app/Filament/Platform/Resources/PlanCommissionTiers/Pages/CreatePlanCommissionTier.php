<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers\Pages;

use App\Filament\Platform\Resources\PlanCommissionTiers\PlanCommissionTierResource;
use App\Models\Plan;
use App\Services\PlanCommissionTierService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePlanCommissionTier extends CreateRecord
{
    protected static string $resource = PlanCommissionTierResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var Plan $plan */
        $plan = Plan::query()->findOrFail($data['plan_id']);

        unset($data['plan_id']);

        try {
            return app(PlanCommissionTierService::class)->create(
                $plan,
                $data,
            );
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('No se puede crear el tramo')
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
}
