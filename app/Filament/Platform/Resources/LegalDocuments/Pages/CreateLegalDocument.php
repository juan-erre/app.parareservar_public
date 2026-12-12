<?php

namespace App\Filament\Platform\Resources\LegalDocuments\Pages;

use App\Filament\Platform\Resources\LegalDocuments\LegalDocumentResource;
use App\Models\LegalDocument;
use App\Services\LegalDocumentService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException; 

class CreateLegalDocument extends CreateRecord
{
    protected static string $resource = LegalDocumentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(LegalDocumentService::class)->create(
            null,
            $data,
        );
    }
}