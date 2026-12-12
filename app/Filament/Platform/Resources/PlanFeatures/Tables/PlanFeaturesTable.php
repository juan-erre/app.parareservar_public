<?php

namespace App\Filament\Platform\Resources\PlanFeatures\Tables;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlanFeaturesTable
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
                    ->label('Funcionalidad')
                    ->formatStateUsing(
                        fn (?string $state): string => match ($state) {
                            'ticket_transfers' => 'Transferencia de entradas',
                            'ticket_validation' => 'Validación de entradas',
                            'custom_branding' => 'Personalización de marca',
                            'reminder_automation' => 'Automatización de recordatorios',
                            'advanced_reports' => 'Informes avanzados',
                            default => $state ?? 'Sin especificar',
                        },
                    )
                    ->searchable()
                    ->sortable(),

                IconColumn::make('enabled')
                    ->label('Activa')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
