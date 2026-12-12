<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class AccountActivationController extends Controller
{
    public function confirm(
        Request $request,
        int $user,
        string $hash,
    ): Response {
        // Comprobar la firma y la caducidad del enlace.
        if (! URL::hasValidSignature($request)) {
            return $this->result(
                false,
                'Enlace no válido o caducado',
                'El enlace de confirmación no es válido o ha caducado. Solicita un nuevo correo de activación.',
                403,
            );
        }

        $result = DB::transaction(function () use ($user, $hash): string {
            $account = User::query()
                ->whereKey($user)
                ->lockForUpdate()
                ->first();

            if (
                ! $account
                || ! hash_equals(sha1($account->email), $hash)
            ) {
                return 'invalid_link';
            }

            // Las cuentas administrativas y las cuentas bloqueadas
            // nunca pueden activarse mediante este procedimiento.
            if (
                $account->is_platform_admin === true
                || $account->status !== UserStatus::Inactive
            ) {
                return 'invalid_state';
            }

            $account->forceFill([
                'email_verified_at' => $account->email_verified_at ?? now(),
                'login_verification_at' => now(),
                'status' => UserStatus::Active,
            ])->save();

            return 'confirmed';
        });

        if ($result === 'invalid_link') {
            return $this->result(
                false,
                'No se ha podido confirmar el correo',
                'El enlace no corresponde a una cuenta válida o ha dejado de ser válido.',
                403,
            );
        }

        if ($result === 'invalid_state') {
            return $this->result(
                false,
                'No se puede activar esta cuenta',
                'La cuenta no puede activarse mediante este enlace. Si necesitas ayuda, contacta con soporte.',
                403,
            );
        }

        return $this->result(
            true,
            'Correo electrónico confirmado',
            'Tu dirección de correo electrónico se ha verificado correctamente. Ya puedes iniciar sesión en la aplicación.',
            200,
        );
    }

    private function result(
        bool $success,
        string $title,
        string $message,
        int $status,
    ): Response {
        return response()->view(
            'auth.account-reactivation-result',
            [
                'success' => $success,
                'title' => $title,
                'message' => $message,
            ],
            $status,
        );
    }
}
