<?php

namespace App\Filament\Platform\Resources\LegalDocuments\Pages;

use App\Filament\Platform\Resources\LegalDocuments\LegalDocumentResource;
use App\Models\LegalDocument;
use App\Services\LegalDocumentService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use App\Enums\LegalDocumentStatus;

class EditLegalDocument extends EditRecord
{
    protected static string $resource = LegalDocumentResource::class;

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        /** @var LegalDocument $record */
        return app(LegalDocumentService::class)->update(
            $record,
            $data,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),

            DeleteAction::make()
                ->label('Archivar')
                ->modalHeading('Archivar documento legal')
                ->modalDescription(
                    'El documento pasará al estado archivado y no se eliminará físicamente.',
                )
                ->color('warning')
                ->using(function (LegalDocument $record): bool {
                    app(LegalDocumentService::class)->archive($record);

                    return true;
                }),
        ];
    }
}

/// desde la edición el botón que conceptualmente sería “Eliminar” pasa a ser Archivar.