<?php

namespace App\Support;

// Reglas que aplicamos para todos los formularios de usuarios
class UserData
{
    public static function normalizeName(?string $value): ?string
    {
        return $value === null ? null : trim($value);
    }

    public static function normalizeLastName(?string $value): ?string
    {
        return $value === null ? null : trim($value);
    }

    public static function normalizePhone(?string $value): ?string
    {
        return $value === null ? null : trim($value);
    }

    public static function normalizeEmail(?string $value): ?string
    {
        return $value === null
            ? null
            : mb_strtolower(trim($value));
    }

    public static function normalize(array $data): array
    {
        foreach ([
            'first_name' => 'normalizeName',
            'last_name' => 'normalizeLastName',
            'phone' => 'normalizePhone',
            'email' => 'normalizeEmail',
        ] as $field => $method) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $data[$field] = self::$method($data[$field]);
            }
        }

        return $data;
    }

    public static function nameRules(): array
    {
        return [
            'string',
            'max:100',
            'regex:/^[\p{L}\p{M}]+(?:[ \'-][\p{L}\p{M}]+)*$/u',
        ];
    }

    public static function lastNameRules(): array
    {
        return [
            'string',
            'max:150',
            'regex:/^[\p{L}\p{M}]+(?:[ \'-][\p{L}\p{M}]+)*$/u',
        ];
    }

    public static function emailRules(): array
    {
        return [
            'string',
            'email:rfc',
            'regex:/^[^@\s]+@[^@\s.]+(?:\.[^@\s.]+)+$/',
            'max:255',
        ];
    }

    public static function phoneRules(): array
    {
        return [
            'string',
            'max:16',
            'regex:/^[0-9+\s().-]+$/',
        ];
    }

    public static function emailMessages(): array
    {
        return [
            'email' => 'Debes introducir una dirección de correo electrónico válida.',
            'regex' => 'El correo electrónico debe incluir un dominio y una extensión, por ejemplo, usuario@gmail.com.',
            'max' => 'El correo electrónico no puede superar los 255 caracteres.',
        ];
    }

    public static function phoneMessages(): array
    {
        return [
            'max' => 'El teléfono no puede superar los 16 caracteres.',
            'regex' => 'El teléfono solo puede contener números, espacios y símbolos telefónicos (+, -, (, ) y .).',
        ];
    }

    public static function validationMessages(): array
    {
        return [
            'first_name.regex' => 'El nombre solo puede contener letras, acentos, espacios, guiones y apóstrofos.',
            'first_name.max' => 'El nombre no puede superar los 100 caracteres.',
            'last_name.regex' => 'Los apellidos solo pueden contener letras, acentos, espacios, guiones y apóstrofos.',
            'last_name.max' => 'Los apellidos no pueden superar los 150 caracteres.',
            'email.email' => self::emailMessages()['email'],
            'email.regex' => self::emailMessages()['regex'],
            'email.max' => self::emailMessages()['max'],
            'phone.max' => self::phoneMessages()['max'],
            'phone.regex' => self::phoneMessages()['regex'],
        ];
    }
}