<?php

namespace App\Filament\Entity\Resources\EntityMembers\Schemas;

use App\Enums\ActiveStatus;
use App\Enums\RoleName;
use App\Models\EntityUser;
use App\Services\EntityMemberService;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EntityMemberInfo
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Miembro de la entidad')
                ->schema([
                    ImageEntry::make('photo')
                        ->label('Foto')
                        ->state(fn (EntityUser $record): ?string =>
                            $record->user?->photo
                        )
                        ->disk('public')
                        ->circular()
                        ->imageSize(120)
                        ->defaultImageUrl(
                            asset('storage/imagenes/perfiles/perfil_default.webp'),
                        ),

                    TextEntry::make('user.first_name')
                        ->label('Nombre:'),

                    TextEntry::make('user.last_name')
                        ->label('Apellidos:'),

                    TextEntry::make('user.email')
                        ->label('Email:'),

                    TextEntry::make('role')
                        ->label('Rol:')
                        ->state(function (EntityUser $record): string {
                            $service = app(EntityMemberService::class);

                            foreach (RoleName::cases() as $role) {
                                if ($service->userHasRole(
                                    $record->user,
                                    $record->entity_id,
                                    $role,
                                )) {
                                    return $role->value;
                                }
                            }

                            return 'unknown';
                        })
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            'owner' => 'Propietario',
                            'admin' => 'Administrador',
                            'manager' => 'Gestor',
                            'staff' => 'Personal',
                            default => 'Sin rol',
                        }),

                    TextEntry::make('status')
                        ->label('Estado en la entidad:')
                        ->state(fn (EntityUser $record): string =>
                            $record->status->value
                        )
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            ActiveStatus::Active->value => 'Activo',
                            ActiveStatus::Inactive->value => 'Inactivo',
                            default => $state,
                        })
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            ActiveStatus::Active->value => 'success',
                            ActiveStatus::Inactive->value => 'danger',
                            default => 'gray',
                        }),
                ])
                ->columns(2),
        ]);
    }
}
