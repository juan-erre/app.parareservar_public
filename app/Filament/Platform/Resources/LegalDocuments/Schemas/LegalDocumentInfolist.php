<?php

namespace App\Filament\Platform\Resources\LegalDocuments\Schemas;

use App\Enums\LegalDocumentStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LegalDocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Documento')
                    ->schema([

                        TextEntry::make('title_es')
                            ->label('Título en español:'),

                        TextEntry::make('type')
                            ->label('Tipo:'),

                        TextEntry::make('version')
                            ->label('Versión:'),

                        TextEntry::make('status')
                            ->label('Estado:')
                            ->badge()
                            ->formatStateUsing(
                                fn (LegalDocumentStatus $state): string => match ($state) {
                                    LegalDocumentStatus::Draft => 'Borrador',
                                    LegalDocumentStatus::Published => 'Publicado',
                                    LegalDocumentStatus::Archived => 'Archivado',
                                },
                            )
                            ->color(
                                fn (LegalDocumentStatus $state): string => match ($state) {
                                    LegalDocumentStatus::Draft => 'info',
                                    LegalDocumentStatus::Published => 'success',
                                    LegalDocumentStatus::Archived => 'grey',
                                },
                            ),

                        TextEntry::make('url')
                            ->label('URL:')
                            ->url(fn (?string $state): ?string => $state),

                    ])
                    ->columns(2),

                Section::make('Registros')
                    ->schema([
                        
                        TextEntry::make('published_at')
                            ->label('Publicado el:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid')
                            ->placeholder('No publicado'),

                        TextEntry::make('created_at')
                            ->label('Creado:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),

                        TextEntry::make('updated_at')
                            ->label('Actualizado:')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),
                    ])
                    ->columns(2),
            ]);
    }
}