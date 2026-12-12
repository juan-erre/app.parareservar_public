<?php

namespace App\Filament\Entity\Resources\EntityInvitations\Schemas;

use App\Enums\RoleName;
use App\Services\EntityMemberService;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EntityInvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->autocomplete('email')
                ->dehydrateStateUsing(
                    fn (?string $state): string =>
                        mb_strtolower(trim($state ?? '')),
                ),

            Select::make('role')
                ->label('Rol para la invitación')
                ->options(function (): array {
                    $actor = auth()->user();
                    $tenantContext = app(TenantContext::class);

                    if (! $actor || ! $tenantContext->has()) {
                        return [];
                    }

                    $entity = $tenantContext->entity();

                    $roles = [
                        RoleName::Manager,
                        RoleName::Staff,
                    ];

                    $members = app(EntityMemberService::class);

                    if (
                        $members->userHasRole(
                            $actor,
                            $entity->getKey(),
                            RoleName::Owner,
                        )
                    ) {
                        array_unshift($roles, RoleName::Admin);
                    }

                    return collect($roles)
                        ->mapWithKeys(
                            fn (RoleName $role): array => [
                                $role->value => match ($role) {
                                    RoleName::Admin => 'Administrador',
                                    RoleName::Manager => 'Gestor',
                                    RoleName::Staff => 'Personal',
                                    default => $role->value,
                                },
                            ],
                        )
                        ->all();
                })
                ->required()
                ->native(false),
        ]);
    }
}
