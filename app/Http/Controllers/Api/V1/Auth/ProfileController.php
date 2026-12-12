<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Shared\UserResource;
use App\Models\User;
use App\Services\UpdateOwnProfileService;
use App\Support\DemoAccount;
use App\Support\UserData;
use App\Support\UserPasswordRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        $user = $request->user()->load('entities');

        return new UserResource($user);
    }

    public function update(
        Request $request,
        UpdateOwnProfileService $updateOwnProfileService,
    ): UserResource {
        /** @var User $user */
        $user = $request->user();

        abort_if(
            $user->is_platform_admin === true,
            403,
            'Los administradores de plataforma solo pueden modificar su perfil desde el backoffice.',
        );

        $request->merge(
            UserData::normalize(
                $request->only(['phone']),
            ),
        );

        $data = $request->validate([
            'phone' => [
                'sometimes',
                'nullable',
                ...UserData::phoneRules(),
            ],
            'photo' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], UserData::validationMessages());

        $user = $updateOwnProfileService->execute($user, $data);

        return new UserResource($user->load('entities'));
    }

    public function updatePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if(
            $user->is_platform_admin === true,
            403,
            'Los administradores de plataforma solo pueden modificar su perfil desde el backoffice.',
        );

        abort_if(
            DemoAccount::matches($user),
            403,
            'La cuenta de demostración no permite cambiar la contraseña.',
        );

        $data = $request->validate(
            [
                'current_password' => [
                    'required',
                    'string',
                ],
                'password' => [
                    'required',
                    ...UserPasswordRules::rules(),
                    'confirmed',
                ],
            ],
            UserPasswordRules::messages(),
        );

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [
                    'La contraseña actual no es correcta.',
                ],
            ]);
        }

        $user->password = $data['password'];
        $user->save();

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if(
            $user->is_platform_admin === true,
            403,
            'Los administradores de plataforma no pueden eliminar su propia cuenta.',
        );

        app(\App\Services\DeleteUserAccountService::class)
            ->execute($user);

        return response()->json([
            'message' => 'Cuenta eliminada correctamente.',
        ]);
    }
}
