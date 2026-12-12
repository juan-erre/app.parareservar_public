<?php

namespace App\Filament\Platform\Resources\Plans\Tables;

use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Enums\PlanStatus;

class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->color(fn ($record): string => match ($record->slug) {
                            'free' => 'success',
                            'pro' => 'info',
                            'enterprise' => 'danger',
                            default => 'gray',
                        })
                    ->searchable()
                    ->sortable(),

                TextColumn::make('price_monthly')
                    ->label('Cuota mensual')
                    ->money('EUR')
                    ->sortable(),

                TextColumn::make('price_yearly')
                    ->label('Cuota anual')
                    ->money('EUR')
                    ->sortable(),

                TextColumn::make('commission_fixed_amount')
                    ->label('Comisión fija')
                    ->money('EUR')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(
                        fn (PlanStatus $state): string => match ($state) {
                            PlanStatus::Active => 'Activo',
                            PlanStatus::Inactive => 'Inactivo',
                            PlanStatus::Retired => 'En retirida',
                        },
                    )
                    ->color(
                        fn (PlanStatus $state): string => match ($state) {
                            PlanStatus::Active => 'success',
                            PlanStatus::Inactive => 'grey',
                            PlanStatus::Retired => 'warning',
                        },
                    ),

                TextColumn::make('active_subscriptions_count')
                    ->label('Suscripciones activas')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }
}