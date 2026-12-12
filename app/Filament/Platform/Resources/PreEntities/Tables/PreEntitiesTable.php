<?php

namespace App\Filament\Platform\Resources\PreEntities\Tables;

use App\Enums\PreEntityStatus;
use App\Models\PreEntity;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PreEntitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('legal_name')
                    ->label('Razón social')
                    ->searchable()
                    ->placeholder('Sin indicar')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('tax_id')
                    ->label('NIF / CIF')
                    ->searchable()
                    ->placeholder('Sin indicar'),

                TextColumn::make('user.first_name')
                    ->label('Solicitante')
                    ->formatStateUsing(
                        fn (?string $state, PreEntity $record): string => filled(
                            trim(($state ?? '') . ' ' . ($record->user?->last_name ?? '')),
                        )
                            ? trim(($state ?? '') . ' ' . ($record->user?->last_name ?? ''))
                            : ($record->user?->email ?? 'Usuario no disponible'),
                    )
                    ->searchable(
                        query: function ($query, string $search): void {
                            $query->whereHas('user', function ($userQuery) use ($search): void {
                                $userQuery
                                    ->where('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                        },
                    ),

                TextColumn::make('email')
                    ->label('Email de la entidad')
                    ->searchable()
                    ->placeholder('Sin indicar')
                    ->copyable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(
                        fn (PreEntityStatus $state): string => match ($state) {
                            PreEntityStatus::Pending => 'Pendiente',
                            PreEntityStatus::NeedsInformation => 'Necesita información',
                            PreEntityStatus::Approved => 'Aprobada',
                            PreEntityStatus::Rejected => 'Rechazada',
                        },
                    )
                    ->color(
                        fn (PreEntityStatus $state): string => match ($state) {
                            PreEntityStatus::Pending => 'warning',
                            PreEntityStatus::NeedsInformation => 'info',
                            PreEntityStatus::Approved => 'success',
                            PreEntityStatus::Rejected => 'danger',
                        },
                    )
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Fecha de solicitud')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->placeholder('Nunca')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        PreEntityStatus::Pending->value => 'Pendiente',
                        PreEntityStatus::NeedsInformation->value => 'Necesita información',
                        PreEntityStatus::Approved->value => 'Aprobada',
                        PreEntityStatus::Rejected->value => 'Rechazada',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
