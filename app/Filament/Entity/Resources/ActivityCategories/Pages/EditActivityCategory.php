<?php

namespace App\Filament\Entity\Resources\ActivityCategories\Pages;

use App\Enums\ActiveStatus;
use App\Filament\Entity\Resources\ActivityCategories\ActivityCategoryResource;
use App\Models\ActivityCategory;
use App\Services\ActivityCategoryService;
use App\Tenancy\TenantContext;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditActivityCategory extends EditRecord
{
    protected static string $resource = ActivityCategoryResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        /** @var ActivityCategory $record */
        return app(ActivityCategoryService::class)->update(
            app(TenantContext::class)->entity(),
            $record,
            $data,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->label('Eliminar categoría')
                ->visible(
                    fn (): bool =>
                        $this->record->status !== ActiveStatus::Active
                        && $this->record->status !== ActiveStatus::Active->value
                        && ! $this->record->activities()->exists()
                        && ! $this->record->children()->exists(),
                )
                ->using(function (ActivityCategory $record): void {
                    app(ActivityCategoryService::class)->delete(
                        app(TenantContext::class)->entity(),
                        $record,
                    );
                }),
        ];
    }
}
