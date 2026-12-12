<?php

namespace App\Actions;

use App\Models\User;
use App\Support\DemoAccount;
use App\Support\UserPasswordRules;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ChangeUserPassword
{
    public function execute(
        User $user,
        string $currentPassword,
        string $newPassword,
    ): void {
        abort_if(
            DemoAccount::matches($user),
            403,
            'La cuenta de demostración no permite cambiar la contraseña.',
        );

        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'data.current_password' => [
                    'La contraseña actual no es correcta.',
                ],
            ]);
        }

        Validator::make(
            ['password' => $newPassword],
            [
                'password' => [
                    ...UserPasswordRules::rules(),
                    'required',
                ],
            ],
            UserPasswordRules::messages(),
        )->validate();

        $user->update([
            'password' => $newPassword,
        ]);
    }
}
