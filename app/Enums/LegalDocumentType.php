<?php

namespace App\Enums;

// Texto legales globales
enum LegalDocumentType: string
{
    case LegalNotice = 'aviso_legal';
    case PrivacyPolicy = 'politica_privacidad';
    case TermsOfUse = 'condiciones_uso';
    case Cookies = 'cookies';
    case Marketing = 'marketing';
    case Contracting = 'contratacion';
    case Refunds = 'devoluciones';

    public function label(): string
    {
        return match ($this) {
            self::LegalNotice => 'Aviso legal (G)',
            self::PrivacyPolicy => 'Política de privacidad (G)',
            self::TermsOfUse => 'Condiciones de uso (G)',
            self::Cookies => 'Cookies (G)',
            self::Marketing => 'Marketing (G)',
            self::Contracting => 'Contratación (G)',
            self::Refunds => 'Devoluciones (G)',
        };
    }

    /**  genera un array con todos los tipos de documentos y sus etiquetas.
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }
}
