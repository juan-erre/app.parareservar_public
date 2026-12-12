<?php

namespace App\Filament\Platform\Resources\LegalDocuments\Tables;

use App\Enums\LegalDocumentStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\LegalDocument;
use App\Services\LegalDocumentService;
use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class LegalDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('title_es')
                    ->label('Título')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('version')
                    ->label('Versión')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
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
                    )
                    ->sortable(),

                TextColumn::make('published_at')
                    ->label('Publicado')
                    ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        LegalDocumentStatus::Draft->value => 'Borrador',
                        LegalDocumentStatus::Published->value => 'Publicado',
                        LegalDocumentStatus::Archived->value => 'Archivado',
                    ]),

            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('archive')
                        ->label('Archivar seleccionados')
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $service = app(LegalDocumentService::class);

                            $records->each(
                                fn (LegalDocument $record) => $service->archive($record),
                            );
                        }),
                ]),
            ]);
    }
}