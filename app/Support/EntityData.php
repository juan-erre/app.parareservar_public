<?php

namespace App\Support;

use App\Rules\SpanishTaxId;

class EntityData
{
    public static function normalizeName(?string $value): ?string
    {
        return $value === null ? null : trim($value);
    }

    public static function normalizeLegalName(?string $value): ?string
    {
        return $value === null ? null : trim($value);
    }

    public static function normalizeTaxId(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_strtoupper(
            preg_replace('/[\s-]+/u', '', trim($value)) ?? '',
        );
    }

    public static function normalizeWebsite(?string $value): ?string
    {
        return $value === null ? null : trim($value);
    }

    public static function normalizeContactPerson(?string $value): ?string
    {
        return $value === null ? null : trim($value);
    }

    public static function normalize(array $data): array
    {
        $normalizers = [
            'name' => 'normalizeName',
            'legal_name' => 'normalizeLegalName',
            'tax_id' => 'normalizeTaxId',
            'email' => 'normalizeEmail',
            'phone' => 'normalizePhone',
            'website' => 'normalizeWebsite',
            'contact_person' => 'normalizeContactPerson',
        ];

        foreach ($normalizers as $field => $method) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $data[$field] = self::$method($data[$field]);
            }
        }

        return $data;
    }

    public static function normalizeEmail(?string $value): ?string
    {
        return UserData::normalizeEmail($value);
    }

    public static function normalizePhone(?string $value): ?string
    {
        return UserData::normalizePhone($value);
    }

    public static function nameRules(): array
    {
        return [
            'string',
            'max:150',
        ];
    }

    public static function legalNameRules(): array
    {
        return [
            'string',
            'max:200',
        ];
    }

    public static function taxIdRules(): array
    {
        return [
            'string',
            'max:50',
            new SpanishTaxId(),
        ];
    }

    public static function emailRules(): array
    {
        return UserData::emailRules();
    }

    public static function phoneRules(): array
    {
        return UserData::phoneRules();
    }

    public static function websiteRules(): array
    {
        return [
            'string',
            'max:255',
        ];
    }

    public static function contactPersonRules(): array
    {
        return [
            'string',
            'max:150',
            'regex:/^[\p{L}\p{M}]+(?:[ \'-][\p{L}\p{M}]+)*$/u',
        ];
    }

    public static function messages(): array
    {
        return [
            'name.required' => 'Debes introducir el nombre de la entidad.',
            'name.string' => 'El nombre de la entidad no tiene un formato válido.',
            'name.max' => 'El nombre de la entidad no puede superar los 150 caracteres.',

            'legal_name.string' => 'La razón social no tiene un formato válido.',
            'legal_name.max' => 'La razón social no puede superar los 200 caracteres.',

            'tax_id.string' => 'El NIF/CIF no tiene un formato válido.',
            'tax_id.max' => 'El NIF/CIF no puede superar los 50 caracteres.',

            'email.email' => UserData::emailMessages()['email'],
            'email.regex' => UserData::emailMessages()['regex'],
            'email.max' => UserData::emailMessages()['max'],

            'phone.max' => UserData::phoneMessages()['max'],
            'phone.regex' => UserData::phoneMessages()['regex'],

            'website.url' => 'Debes introducir una dirección web válida, incluyendo el protocolo (por ejemplo, https://www.ejemplo.es).',
            'website.max' => 'La dirección web no puede superar los 255 caracteres.',

            'contact_person.max' => 'La persona de contacto no puede superar los 150 caracteres.',
            'contact_person.regex' => 'La persona de contacto solo puede contener letras, acentos, espacios, guiones y apóstrofos.',
        ];
    }

    public static function isValidTaxId(string $value): bool    {
        $value = self::normalizeTaxId($value) ?? '';

        if (preg_match('/^[0-9]{8}[A-Z]$/', $value) === 1) {
            return self::validDni($value);
        }

        if (preg_match('/^[XYZ][0-9]{7}[A-Z]$/', $value) === 1) {
            return self::validNie($value);
        }

        if (preg_match('/^[KLM][0-9]{7}[A-Z]$/', $value) === 1) {
            return self::validSpecialNif($value);
        }

        if (preg_match('/^[ABCDEFGHJNPQRSUVW][0-9]{7}[0-9A-J]$/', $value) === 1) {
            return self::validCif($value);
        }

        return false;
    }

    private static function validDni(string $value): bool
    {
        $number = (int) substr($value, 0, 8);
        $letters = 'TRWAGMYFPDXBNJZSQVHLCKE';

        return $value[8] === $letters[$number % 23];
    }

    private static function validNie(string $value): bool
    {
        $prefix = match ($value[0]) {
            'X' => '0',
            'Y' => '1',
            'Z' => '2',
        };

        $number = (int) ($prefix . substr($value, 1, 7));
        $letters = 'TRWAGMYFPDXBNJZSQVHLCKE';

        return $value[8] === $letters[$number % 23];
    }

    private static function validSpecialNif(string $value): bool
    {
        $number = (int) substr($value, 1, 7);
        $letters = 'TRWAGMYFPDXBNJZSQVHLCKE';

        return $value[8] === $letters[$number % 23];
    }

    private static function validCif(string $value): bool
    {
        $type = $value[0];
        $digits = substr($value, 1, 7);

        $sum = 0;

        for ($index = 0; $index < 7; $index++) {
            $digit = (int) $digits[$index];

            if ($index % 2 === 0) {
                $doubled = $digit * 2;
                $sum += intdiv($doubled, 10) + ($doubled % 10);
            } else {
                $sum += $digit;
            }
        }

        $controlDigit = (10 - ($sum % 10)) % 10;
        $controlLetter = 'JABCDEFGHI'[$controlDigit];
        $providedControl = $value[8];

        if (in_array($type, ['A', 'B', 'E', 'H'], true)) {
            return $providedControl === (string) $controlDigit;
        }

        if (in_array($type, ['P', 'Q', 'S'], true)) {
            return $providedControl === $controlLetter;
        }

        return $providedControl === (string) $controlDigit
            || $providedControl === $controlLetter;
    }
}
