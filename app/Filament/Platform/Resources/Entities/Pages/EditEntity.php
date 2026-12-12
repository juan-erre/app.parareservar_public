<?php

namespace App\Filament\Platform\Resources\Entities\Pages;

use App\Enums\ActiveStatus;
use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Filament\Platform\Resources\Entities\EntityResource;
use App\Models\Entity;
use App\Models\User;
use App\Services\EntityPlanService;
use App\Services\PlatformEntityService;
use App\Services\DeleteEntityService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditEntity extends EditRecord
{
    protected static string $resource = EntityResource::class;

    // Precarga de datos antes de mostrar el formulario
    protected function mutateFormDataBeforeFill(
        array $data,
    ): array {
        /** @var Entity $record */
        $record = $this->record;

        $data['owner_user_id'] = DB::table('entity_user')
            ->join('users', 'users.id', '=', 'entity_user.user_id')
            ->join('model_has_roles', function ($join) use ($record) {
                $join->on(
                    'model_has_roles.model_id',
                    '=',
                    'users.id',
                )
                    ->where(
                        'model_has_roles.model_type',
                        User::class,
                    )
                    ->where(
                        'model_has_roles.team_id',
                        '=',
                        $record->id,
                    );
            })
            ->join('roles', function ($join) use ($record) {
                $join->on(
                    'roles.id',
                    '=',
                    'model_has_roles.role_id',
                )
                    ->where(
                        'roles.name',
                        '=',
                        RoleName::Owner->value,
                    )
                    ->where('roles.guard_name', '=', 'web')
                    ->where('roles.team_id', '=', $record->id);
            })
            ->where('entity_user.entity_id', $record->id)
            ->where(
                'entity_user.status',
                ActiveStatus::Active->value,
            )
            ->where('users.is_platform_admin', false)
            ->whereNull('users.deleted_at')
            ->value('users.id');

        $subscription = app(EntityPlanService::class)
            ->latestSubscription($record);

        $originalPlanId = $subscription?->plan_id;

        $data['subscription_plan_id'] = $originalPlanId;
        $data['subscription_original_plan_id'] = $originalPlanId;
        $data['subscription_status'] = $subscription?->status
            ?? SubscriptionStatus::Active->value;

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        if (! $record instanceof Entity) {
            throw new \LogicException(
                'El registro no es una entidad.',
            );
        }

        unset($data['subscription_original_plan_id']);

        return app(PlatformEntityService::class)
            ->update($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->authorize(
                    fn (Entity $record): bool => auth()->user()
                        ?->can('delete', $record) ?? false,
                )
                ->using(function (Entity $record): bool {
                    if (! auth()->user()?->can('delete', $record)) {
                        return false;
                    }

                    app(DeleteEntityService::class)->execute($record);

                    return true;
                }),
        ];
    }
}
