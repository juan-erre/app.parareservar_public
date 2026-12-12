<?php

namespace App\Observers;

use App\Models\User;
use App\Notifications\PlatformUserRegistered;
use Illuminate\Support\Facades\Notification;

// Es un componente basado en el patrón Observer que mantiene desacoplada la lógica de notificaciones. En lugar de saturar los controladores de registro o creación de usuarios con código para avisar a los superadministradores, este observador se encarga de alertar de forma limpia y transparente a todo el equipo de gestión cada vez que entra un nuevo usuario al sistema.
class UserObserver
{
    public function created(User $user): void
    {
        $admins = User::query()
            ->where('is_platform_admin', true)
            ->whereKeyNot($user->id)
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::send(
            $admins,
            new PlatformUserRegistered(
                $user->id,
                trim($user->first_name . ' ' . $user->last_name),
                $user->email,
            ),
        );
    }
}


/// Observa la creacion de un usuario (excepto platform_admin que crea una propia cuenta) para notificarlo