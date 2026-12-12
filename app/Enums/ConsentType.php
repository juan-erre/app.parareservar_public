<?php

namespace App\Enums;

use App\Models\LegalDocument;

// Consentimientos globales
enum ConsentType: string
{
    case Privacy = 'privacy';
    case DataTransfer = 'data_transfer';
    case ImageTransfer = 'image_transfer';
    case Cookies = 'cookies';
    case Marketing = 'commercial_communications';

    public function label(): string
    {
        return match ($this) {
            self::Privacy => 'Política de privacidad (G)',
            self::DataTransfer => 'Cesión de datos (G)',
            self::ImageTransfer => 'Cesión de imagen (G)',
            self::Cookies => 'Cookies (G)',
            self::Marketing => 'Marketing (G)',
        };
    }
    
    // Esto asocia que documento legal (Global) necesita cada consentimiento
    public function legalDocumentType(): LegalDocumentType
    {
        return match ($this) {
            self::Privacy,
            self::DataTransfer,
            self::ImageTransfer => LegalDocumentType::PrivacyPolicy,

            self::Cookies => LegalDocumentType::Cookies,

            self::Marketing => LegalDocumentType::Marketing,
        };
    }

    // Y esto llama a la funcion (que esta en el modelo) que comprueba que el documento legal (Global) este publicado
    public function publishedLegalDocument(): ?LegalDocument
    {
        return LegalDocument::findLatestPublishedGlobal(
            $this->legalDocumentType(),
        );
    }
}
