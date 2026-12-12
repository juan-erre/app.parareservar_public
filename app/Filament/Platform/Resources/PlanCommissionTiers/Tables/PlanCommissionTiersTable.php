<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanCommissionTiersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('min_pvp')
            ->columns([
                TextColumn::make('plan.name')
                    ->label('Plan')
                    ->color(fn ($record): string => match ($record->plan?->slug) {
                        'free' => 'success',
                        'pro' => 'info',
                        'enterprise' => 'danger',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),

                TextColumn::make('min_pvp')
                    ->label('PVP mínimo')
                    ->money('EUR')
                    ->sortable(),

                TextColumn::make('max_pvp')
                    ->label('PVP máximo')
                    ->formatStateUsing(
                        fn ($state): string => $state === null
                            ? 'Sin límite'
                            : number_format((float) $state, 2, ',', '.') . ' €',
                    )
                    ->sortable(),

                TextColumn::make('percentage')
                    ->label('Comisión')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}