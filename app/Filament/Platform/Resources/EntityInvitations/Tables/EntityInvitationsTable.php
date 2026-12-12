<?php

namespace App\Filament\Platform\Resources\EntityInvitations\Tables;

use App\Enums\RoleName;
use App\Models\EntityInvitation;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;


class EntityInvitationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entity.name')
                    ->label('Entidad')
                    ->placeholder('Entidad no disponible')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Correo electrónico')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('role')
                    ->label('Rol')
                    ->formatStateUsing(
                        fn (RoleName|string|null $state): string => match ($state) {
                            RoleName::Admin, RoleName::Admin->value => 'Administrador',
                            RoleName::Manager, RoleName::Manager->value => 'Gestor',
                            RoleName::Staff, RoleName::Staff->value => 'Personal',
                            RoleName::Owner, RoleName::Owner->value => 'Propietario',
                            default => (string) $state,
                        },
                    )
                    ->sortable(),

                TextColumn::make('inviter.email')
                    ->label('Invitada por')
                    ->placeholder('Usuario no disponible')
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label('Enviada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('expires_at')
                    ->label('Caduca')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->state(
                        fn (EntityInvitation $record): string => match (true) {
                            $record->accepted_at !== null => 'Aceptada',
                            $record->revoked_at !== null => 'Revocada',
                            $record->expires_at === null
                                || $record->expires_at->isPast() => 'Caducada',
                            default => 'Pendiente',
                        },
                    )
                    ->badge()
                    ->color(
                        fn (string $state): string => match ($state) {
                            'Aceptada' => 'success',
                            'Revocada' => 'danger',
                            'Caducada' => 'gray',
                            default => 'warning',
                        },
                    ),
            ])
            ->filters([
                SelectFilter::make('entity_id')
                    ->label('Entidad')
                    ->options(
                        fn (): array => \App\Models\Entity::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all(),
                    ),

                SelectFilter::make('role')
                    ->label('Rol')
                    ->options([
                        RoleName::Admin->value => 'Administrador',
                        RoleName::Manager->value => 'Gestor',
                        RoleName::Staff->value => 'Personal',
                    ]),

                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'accepted' => 'Aceptada',
                        'revoked' => 'Revocada',
                        'expired' => 'Caducada',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'pending' => $query
                                ->whereNull('accepted_at')
                                ->whereNull('revoked_at')
                                ->where('expires_at', '>', now()),

                            'accepted' => $query
                                ->whereNotNull('accepted_at'),

                            'revoked' => $query
                                ->whereNotNull('revoked_at'),

                            'expired' => $query
                                ->whereNull('accepted_at')
                                ->whereNull('revoked_at')
                                ->where(function (Builder $query): void {
                                    $query
                                        ->whereNull('expires_at')
                                        ->orWhere('expires_at', '<=', now());
                                }),

                            default => $query,
                        };
                    }),
            ])
            ->defaultSort('created_at', 'desc');

    }
}