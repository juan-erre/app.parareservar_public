<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

// Reglas para la contraseña para todos los accesos
class UserPasswordRules
{
    public static function rules(): array
    {
        return [
            'string',
            Password::min(12)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->uncompromised(),
        ];
    }

    public static function messages(): array
    {
        return [
            'password.required' => 'Debes introducir una contraseña.',
            'password.string' => 'La contraseña no tiene un formato válido.',
            'password.min' => 'La contraseña debe tener al menos 12 caracteres.',
            'password.letters' => 'La contraseña debe contener al menos una letra.',
            'password.mixed' => 'La contraseña debe contener letras mayúsculas y minúsculas.',
            'password.numbers' => 'La contraseña debe contener al menos un número.',
            'password.uncompromised' => 'Esta contraseña ha aparecido en filtraciones de datos. Elige otra diferente.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ];
    }
}
