<?php

namespace App\Filament\Entity\Resources\EntityMembers\Tables;

use App\Enums\ActiveStatus;
use App\Filament\Entity\Resources\EntityMembers\EntityMemberResource;
use App\Models\EntityUser;
use App\Services\EntityMemberService;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class EntityMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.first_name')
                    ->label('Nombre')
                    ->searchable(),

                TextColumn::make('user.last_name')
                    ->label('Apellidos')
                    ->searchable(),

                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->color(fn (EntityUser $record): string =>
                        auth()->id() === $record->user_id
                            ? 'primary'
                            : 'gray'
                    ),

                TextColumn::make('user.roles.name')
                    ->label('Rol')
                    ->formatStateUsing(fn ($state): string => match ($state) {
                        'owner' => 'Propietario',
                        'admin' => 'Administrador',
                        'manager' => 'Gestor',
                        'staff' => 'Personal',
                        default => ucfirst((string) $state),
                    }),

                TextColumn::make('status')
                    ->label('Estado en la entidad')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => match ($state->value ?? $state) {
                        'active' => 'Activo',
                        'inactive' => 'Inactivo',
                        default => (string) ($state->value ?? $state),
                    })
                    ->color(fn ($state): string => match ($state->value ?? $state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('entity_id')
                    ->label('Entidad')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])

            ->recordUrl(
                fn (EntityUser $record): string =>
                    \App\Filament\Entity\Resources\EntityMembers\Pages\ViewEntityMember::getUrl([
                        'record' => $record,
                    ])
            )

            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        ActiveStatus::Active->value => 'Activo',
                        ActiveStatus::Inactive->value => 'Inactivo',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(function (EntityUser $record): bool {
                        if (auth()->id() === $record->user_id) {
                            return false;
                        }

                        $isOwner = app(\App\Services\EntityMemberService::class)
                            ->userHasRole(
                                $record->user,
                                $record->entity_id,
                                \App\Enums\RoleName::Owner,
                            );

                        return ! $isOwner
                            && EntityMemberResource::canEdit($record);
                    }),

                DeleteAction::make()
                    ->label('Desvincular')
                    ->visible(fn (EntityUser $record): bool =>
                        Gate::allows('delete', $record)
                    )
                    ->using(function (EntityUser $record): void {
                        app(EntityMemberService::class)->remove(
                            $record,
                            auth()->user(),
                        );
                    }),

            ]);
    }
}
