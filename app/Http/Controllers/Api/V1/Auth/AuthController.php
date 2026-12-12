<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\RecordUserLogin;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\Api\V1\Shared\UserResource;
use App\Models\User;
use App\Notifications\AccountActivationNotification;
use App\Services\RestoreDeletedUserService;
use App\Services\SafeNotificationSender;
use App\Support\UserData;
use App\Support\UserPasswordRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $email = UserData::normalizeEmail(
            $request->string('email')->toString(),
        );

        $user = User::query()
            ->whereRaw(
                'LOWER(TRIM(email)) = ?',
                [$email],
            )
            ->first();

        if (
            $user === null
            || ! Hash::check(
                $request->string('password')->toString(),
                $user->password,
            )
        ) {
            return response()->json([
                'message' => 'Las credenciales no son válidas.',
            ], 401);
        }

        // Una cuenta bloqueada nunca se reactiva mediante correo.
        if ($user->status === UserStatus::Blocked) {
            return response()->json([
                'message' => 'Tu cuenta ha sido suspendida. Contacta con soporte si necesitas revisar esta decisión.',
                'reason' => 'account_blocked',
            ], 403);
        }

        $cutoff = now()->subYears(2);

        // Primer inicio de sesión: todavía no hay un acceso registrado
        // ni una verificación específica para habilitarlo.
        $firstLoginRequiresVerification =
            $user->last_login_at === null
            && $user->login_verification_at === null;

        // Último inicio de sesión hace más de dos años, sin una
        // verificación posterior a aquel acceso.
        $staleLoginRequiresVerification =
            $user->last_login_at !== null
            && $user->last_login_at->lte($cutoff)
            && (
                $user->login_verification_at === null
                || $user->login_verification_at->lte(
                    $user->last_login_at,
                )
            );

        $requiresVerification =
            $user->status === UserStatus::Inactive
            || $firstLoginRequiresVerification
            || $staleLoginRequiresVerification
            || $user->email_verified_at === null;

        if (
            $user->is_platform_admin === true
            && $requiresVerification
        ) {
            if ($user->status !== UserStatus::Inactive) {
                $user->forceFill([
                    'status' => UserStatus::Inactive,
                    'email_verified_at' => null,
                    'login_verification_at' => null,
                ])->save();
            }

            return response()->json([
                'message' => 'La cuenta administrativa no puede recuperar el acceso mediante verificación por correo.',
                'reason' => 'platform_admin_reactivation_not_allowed',
            ], 403);
        }

        if ($requiresVerification) {
            // Solo cambiamos los datos de verificación cuando la cuenta
            // todavía no estaba inactiva. Los intentos posteriores no
            // deben invalidar una verificación nueva.
            if ($user->status !== UserStatus::Inactive) {
                $user->forceFill([
                    'status' => UserStatus::Inactive,
                    'email_verified_at' => null,
                    'login_verification_at' => null,
                ])->save();
            }

            // Limitar el envío a una notificación cada 15 minutos
            // por usuario.
            RateLimiter::attempt(
                'account-activation-email:' . $user->id,
                1,
                function () use ($user): void {
                    app(SafeNotificationSender::class)->sendTo(
                        $user,
                        new AccountActivationNotification(),
                        'auth.login.account_activation',
                        ['user_id' => $user->getKey()],
                    );
                },
                900,
            );

            $reason = $user->last_login_at === null
                ? 'first_login_verification_required'
                : 'account_reactivation_required';

            return response()->json([
                'message' => 'Debes confirmar tu correo electrónico para activar tu cuenta antes de iniciar sesión.',
                'reason' => $reason,
            ], 403);
        }

        if ($user->status !== UserStatus::Active) {
            return response()->json([
                'message' => 'No puedes iniciar sesión con el estado actual de tu cuenta.',
            ], 403);
        }

        // Registrar el acceso solo cuando se permite entrar.
        app(RecordUserLogin::class)->execute($user);

        $deviceName = $request->string('device_name')->toString();

        if ($deviceName === '') {
            $deviceName = 'api';
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => (new UserResource(
                    $user->load('entities'),
                ))->resolve(),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->load('entities');

        return response()->json([
            'data' => $this->userPayload($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token !== null) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'photo' => $user->photo,
            'status' => $user->status->value,
            'locale' => $user->locale->value,
            'is_platform_admin' => $user->is_platform_admin,

            'entities' => $user->entities->map(
                fn ($entity) => [
                    'id' => $entity->id,
                    'name' => $entity->name,
                    'slug' => $entity->slug,
                    'status' => $entity->status->value,
                    'membership_status' => $entity->pivot->status->value,
                ],
            )->values(),
        ];
    }

    public function register(Request $request): JsonResponse
    {
        // Normalizar los datos antes de validarlos.
        $request->merge(
            UserData::normalize(
                $request->only([
                    'first_name',
                    'last_name',
                    'email',
                    'phone',
                ]),
            ),
        );

        $data = $request->validate(
            [
                'first_name' => [
                    'required',
                    ...UserData::nameRules(),
                ],
                'last_name' => [
                    'required',
                    ...UserData::lastNameRules(),
                ],
                'email' => [
                    'required',
                    ...UserData::emailRules(),
                ],
                'phone' => [
                    'sometimes',
                    'nullable',
                    ...UserData::phoneRules(),
                ],
                'password' => [
                    'required',
                    ...UserPasswordRules::rules(),
                    'confirmed',
                ],
            ],
            array_merge(
                UserData::validationMessages(),
                UserPasswordRules::messages(),
            ),
        );

        $actor = $request->user();

        [$user, $sendVerification] = DB::transaction(
            function () use ($data, $actor): array {
                $existingUser = User::withTrashed()
                    ->whereRaw(
                        'LOWER(TRIM(email)) = ?',
                        [$data['email']],
                    )
                    ->lockForUpdate()
                    ->first();

                // No revelar si el correo pertenece a una cuenta activa.
                // No modificar la cuenta ni enviar otra notificación.
                if ($existingUser && ! $existingUser->trashed()) {
                    return [$existingUser, false];
                }

                // Recuperar la cuenta eliminada conservando su ID.
                if ($existingUser) {
                    abort_if(
                        $actor?->is_platform_admin === true,
                        403,
                        'Los administradores de plataforma no pueden restaurar cuentas desde la API.',
                    );

                    $user = app(RestoreDeletedUserService::class)->restore(
                        $existingUser->id,
                        $data,
                    );

                    return [
                        $user,
                        $user->status !== UserStatus::Blocked,
                    ];
                }

                // Crear una cuenta nueva, siempre inactiva y sin privilegios.
                $user = new User();

                $user->forceFill([
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make($data['password']),
                    'status' => UserStatus::Inactive,
                    'is_platform_admin' => false,
                    'email_verified_at' => null,
                    'login_verification_at' => null,
                ])->save();

                return [$user, true];
            },
        );

        // Nunca enviar una verificación para una cuenta globalmente bloqueada.
        if ($sendVerification) {
            app(SafeNotificationSender::class)->sendTo(
                $user,
                new AccountActivationNotification(),
                'auth.register.account_activation',
                ['user_id' => $user->getKey()],
            );
        }

        return response()->json([
            'message' => 'Si la solicitud puede tramitarse, recibirás un correo electrónico con las instrucciones necesarias.',
        ], 201);
    }
}

// NOTA: no devolvemos nunca el token almacenado en personal_access_tokens,
// solamente el plainTextToken recién creado.
