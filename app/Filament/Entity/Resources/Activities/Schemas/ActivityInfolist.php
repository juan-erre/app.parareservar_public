<?php

namespace App\Filament\Entity\Resources\Activities\Schemas;

use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación')
                    ->schema([
                        TextEntry::make('name_es')
                            ->label('Nombre:'),

                        TextEntry::make('categories.name_es')
                            ->label('Categorías:')
                            ->listWithLineBreaks()
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Configuración')
                    ->schema([
                        TextEntry::make('booking_type')
                            ->label('Frecuencia de la actividad:')
                            ->formatStateUsing(
                                fn (BookingType|string|null $state): string => match (
                                    $state instanceof BookingType
                                        ? $state
                                        : BookingType::tryFrom((string) $state)
                                ) {
                                    BookingType::Session => 'Por sesiones',
                                    BookingType::SingleEvent => 'Evento único',
                                    default => '—',
                                },
                            )
                            ->color(
                                fn (BookingType|string|null $state): string => match (
                                    $state instanceof BookingType
                                        ? $state
                                        : BookingType::tryFrom((string) $state)
                                ) {
                                    BookingType::Session => 'info',
                                    BookingType::SingleEvent => 'primary',
                                    default => 'gray',
                                },
                            ),

                        TextEntry::make('status')
                            ->label('Estado:')
                            ->badge()
                            ->formatStateUsing(
                                fn (ActivityStatus|string|null $state): string => match (
                                    $state instanceof ActivityStatus
                                        ? $state
                                        : ActivityStatus::tryFrom((string) $state)
                                ) {
                                    ActivityStatus::Draft => 'Borrador',
                                    ActivityStatus::Published => 'Publicada',
                                    ActivityStatus::Cancelled => 'Cancelada',
                                    ActivityStatus::Archived => 'Archivada',
                                    default => '—',
                                },
                            )
                            ->color(
                                fn (ActivityStatus|string|null $state): string => match (
                                    $state instanceof ActivityStatus
                                        ? $state
                                        : ActivityStatus::tryFrom((string) $state)
                                ) {
                                    ActivityStatus::Draft => 'gray',
                                    ActivityStatus::Published => 'success',
                                    ActivityStatus::Cancelled => 'danger',
                                    ActivityStatus::Archived => 'warning',
                                    default => 'gray',
                                },
                            ),
                    ])
                    ->columns(2),

                Section::make('Datos')
                    ->schema([
                        ImageEntry::make('image')
                            ->label('Cartel:')
                            ->disk('public')
                            ->height(250)
                            ->width(180)
                            ->extraImgAttributes([
                                'class' => 'object-contain rounded-lg',
                            ])
                            ->placeholder('Sin cartel')
                            ->columnSpanFull(),

                        TextEntry::make('short_description_es')
                            ->label('Descripción corta:')
                            ->placeholder('—')
                            ->columnSpanFull(),

                        TextEntry::make('description_es')
                            ->label('Descripción:')
                            ->placeholder('—')
                            ->columnSpanFull(),

                        TextEntry::make('performer')
                            ->label('Artista / intérprete:')
                            ->placeholder('—'),

                        TextEntry::make('publication_url')
                            ->label('URL de publicación:')
                            ->url(fn (?string $state): ?string => $state)
                            ->openUrlInNewTab()
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Actividad creada el')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('updated_at')
                            ->label('Última modificación')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),
                    ])
                    ->columns(2),
            ]);
    }
}
