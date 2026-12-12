<?php

namespace App\Filament\Platform\Resources\PreEntities\Schemas;

use App\Enums\PreEntityStatus;
use App\Models\PreEntity;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PreEntityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Usuario solicitante')
                    ->schema([
                        TextEntry::make('applicant_name')
                            ->label('Nombre:')
                            ->state(
                                fn (PreEntity $record): ?string => $record->user
                                    ? trim(
                                        $record->user->first_name . ' '
                                        . $record->user->last_name,
                                    )
                                    : null,
                            )
                            ->placeholder('Usuario no disponible'),

                        TextEntry::make('user.email')
                            ->label('Email del usuario:')
                            ->placeholder('Usuario no disponible')
                            ->copyable(),
                    ])
                    ->columns(2),

                Section::make('Identificación de la entidad')
                    ->schema([
                        ImageEntry::make('logo')
                            ->label('Logo:')
                            ->disk('public')
                            ->height(80)
                            ->width(80)
                            ->extraImgAttributes([
                                'class' => 'object-contain rounded-lg',
                            ])
                            ->placeholder('Sin logo'),

                        TextEntry::make('name')
                            ->label('Nombre:'),

                        TextEntry::make('legal_name')
                            ->label('Razón social:')
                            ->placeholder('Sin indicar'),

                        TextEntry::make('tax_id')
                            ->label('NIF / CIF:')
                            ->placeholder('Sin indicar'),
                    ])
                    ->columns(2),

                Section::make('Contacto de la entidad')
                    ->schema([
                        TextEntry::make('email')
                            ->label('Email:')
                            ->placeholder('Sin indicar')
                            ->copyable(),

                        TextEntry::make('phone')
                            ->label('Teléfono:')
                            ->placeholder('Sin indicar')
                            ->copyable(),

                        TextEntry::make('website')
                            ->label('Sitio web:')
                            ->placeholder('Sin indicar')
                            ->url(
                                fn (?string $state): ?string => filled($state)
                                    ? (
                                        preg_match('~^https?://~i', $state)
                                            ? $state
                                            : 'https://' . $state
                                    )
                                    : null,
                            )
                            ->openUrlInNewTab(),

                        TextEntry::make('contact_person')
                            ->label('Persona de contacto:')
                            ->placeholder('Sin indicar'),
                    ])
                    ->columns(2),

                Section::make('Estado de la solicitud')
                    ->schema([
                        TextEntry::make('status')
                            ->label('Estado:')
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
                            ),

                        TextEntry::make('entity_id')
                            ->label('ID de la entidad creada:')
                            ->placeholder('Todavía no se ha creado'),

                        TextEntry::make('rejection_reason')
                            ->label('Motivo del rechazo:')
                            ->placeholder('Sin motivo indicado')
                            ->columnSpanFull(),

                        TextEntry::make('reviewer_name')
                            ->label('Revisada por:')
                            ->state(
                                fn (PreEntity $record): ?string => $record->reviewer
                                    ? trim(
                                        $record->reviewer->first_name . ' '
                                        . $record->reviewer->last_name,
                                    )
                                    : null,
                            )
                            ->placeholder('Todavía no revisada'),

                        TextEntry::make('reviewed_at')
                            ->label('Fecha de revisión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('Todavía no revisada'),
                    ])
                    ->columns(2),

                Section::make('Registro')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Solicitada:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('updated_at')
                            ->label('Última actualización:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),
                    ])
                    ->columns(2),
            ]);
    }
}
