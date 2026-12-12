<?php

namespace App\Filament\Platform\Resources\PlanLimits\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanLimitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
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

                TextColumn::make('code')
                    ->label('Limitación')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'activities' => 'Numero de actividades',
                        default => $state ?? 'Sin especificar',
                    })
                    ->searchable()
                    ->sortable(),

                TextColumn::make('value')
                    ->label('Valor límite')
                    ->formatStateUsing(
                        fn ($state): string => $state === null
                            ? 'Ilimitado'
                            : number_format((float) $state),
                    )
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
            ]);
    }
}