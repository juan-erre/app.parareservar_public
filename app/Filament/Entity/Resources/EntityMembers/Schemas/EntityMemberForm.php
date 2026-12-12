<?php

namespace App\Filament\Entity\Resources\EntityMembers\Schemas;

use App\Enums\ActiveStatus;
use App\Enums\RoleName;
use App\Filament\Entity\Resources\EntityMembers\EntityMemberResource;
use App\Models\EntityUser;
use App\Services\EntityMemberService;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class EntityMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('role')
                ->label('Rol')
                ->options(function (EntityUser $record): array {
                    $actor = auth()->user();

                    $options = collect(RoleName::cases())
                        ->reject(fn (RoleName $role): bool =>
                            $role === RoleName::Owner
                        );

                    if (
                        ! $actor?->is_platform_admin
                        && ! app(EntityMemberService::class)->userHasRole(
                            $actor,
                            $record->entity_id,
                            RoleName::Owner,
                        )
                    ) {
                        $options = $options->reject(
                            fn (RoleName $role): bool =>
                                $role === RoleName::Admin
                        );
                    }

                    return $options->mapWithKeys(
                        fn (RoleName $role): array => [
                            $role->value => match ($role) {
                                RoleName::Owner => 'Propietario',
                                RoleName::Admin => 'Administrador',
                                RoleName::Manager => 'Gestor',
                                RoleName::Staff => 'Personal',
                            },
                        ],
                    )->all();
                })
                ->required()
                ->visible(fn (EntityUser $record): bool =>
                    ! app(EntityMemberService::class)->userHasRole(
                        $record->user,
                        $record->entity_id,
                        RoleName::Owner,
                    )
                )
                ->disabled(fn (EntityUser $record): bool =>
                    ! EntityMemberResource::canChangeRole($record)
                ),

            Select::make('status')
                ->label('Estado en la entidad')
                ->options([
                    ActiveStatus::Active->value => 'Activo',
                    ActiveStatus::Inactive->value => 'Inactivo',
                ])
                ->required()
                ->visible(fn (EntityUser $record): bool =>
                    ! app(EntityMemberService::class)->userHasRole(
                        $record->user,
                        $record->entity_id,
                        RoleName::Owner,
                    )
                )
                ->disabled(fn (EntityUser $record): bool =>
                    ! EntityMemberResource::canChangeMembershipStatus($record)
                ),
        ]);
    }
}
