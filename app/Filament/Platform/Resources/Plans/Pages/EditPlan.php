<?php

namespace App\Filament\Platform\Resources\Plans\Pages;

use App\Filament\Platform\Resources\Plans\PlanResource;
use App\Models\Plan;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Enums\PlanStatus;
use App\Services\PlanLifecycleService;

class EditPlan extends EditRecord
{
    protected static string $resource = PlanResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        /** @var Plan $record */
        $record->update($data);

        return $record->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->disabled(
                    fn (Plan $record): bool =>
                        $record->status !== PlanStatus::Inactive,
                )
                ->tooltip(
                    fn (Plan $record): ?string =>
                        $record->status !== PlanStatus::Inactive
                            ? 'Solo se pueden eliminar planes inactivos.'
                            : null,
                )
                ->using(function (Plan $record): bool {
                    app(PlanLifecycleService::class)->delete($record);

                    return true;
                }),
        ];
    }

}