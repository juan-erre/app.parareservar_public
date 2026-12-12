<?php

namespace App\Filament\Platform\Resources\Buyers\Pages;

use App\Enums\UserStatus;
use App\Filament\Platform\Resources\Buyers\BuyerResource;
use App\Models\User;
use App\Notifications\AccountActivationNotification;
use App\Support\UserStatusRules;
use App\Services\CreateOrRestoreUserService;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class CreateBuyer extends CreateRecord
{
    protected static string $resource = BuyerResource::class;

    protected bool $restoredAccount = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        unset(
            $data['password_confirmation'],
            $data['is_platform_admin'],
        );

        return UserStatusRules::forceInactiveOnCreate($data);
    }

    protected function handleRecordCreation(array $data): Model
    {
        if (! Auth::user()?->can('create', User::class)) {
            throw new AuthorizationException(
                'No tienes permiso para crear esta cuenta.',
            );
        }

        $result = app(CreateOrRestoreUserService::class)->execute($data);

        $this->restoredAccount = $result['restored'];

        return $result['user'];
    }

    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->record;

        $activationEmailSent = false;

        if ($user->status !== UserStatus::Blocked) {
            try {
                $user->notify(new AccountActivationNotification());

                $activationEmailSent = true;
            } catch (Throwable $exception) {
                Log::error(
                    'No se pudo enviar el correo de activación de usuario.',
                    [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'exception' => $exception,
                    ],
                );
            }
        }

        if ($this->restoredAccount) {
            $body = match (true) {
                $user->status === UserStatus::Blocked =>
                    'La cuenta se ha recuperado, pero continúa bloqueada globalmente.',

                $activationEmailSent =>
                    'La cuenta se ha recuperado. Se ha enviado un nuevo correo de verificación.',

                default =>
                    'La cuenta se ha recuperado, pero no se pudo enviar el correo de verificación. Revisa la configuración del servicio de correo y vuelve a intentar el envío.',
            };

            $notification = FilamentNotification::make()
                ->title('Cuenta recuperada')
                ->body($body)
                ->persistent();

            if (
                $user->status !== UserStatus::Blocked
                && ! $activationEmailSent
            ) {
                $notification->warning();
            }

            $notification->send();

            return;
        }

        if ($user->status === UserStatus::Blocked) {
            FilamentNotification::make()
                ->title('Usuario creado')
                ->body(
                    'La cuenta se ha creado, pero está bloqueada globalmente y no se ha enviado el correo de activación.',
                )
                ->warning()
                ->persistent()
                ->send();

            return;
        }

        if ($activationEmailSent) {
            FilamentNotification::make()
                ->title('Usuario creado')
                ->body(
                    'Se ha creado la cuenta y se ha enviado el correo de verificación.',
                )
                ->success()
                ->send();

            return;
        }

        FilamentNotification::make()
            ->title('Usuario creado, correo no enviado')
            ->body(
                'La cuenta se ha creado correctamente, pero no se pudo enviar el correo de verificación. Revisa la configuración SMTP y vuelve a intentar el envío.',
            )
            ->warning()
            ->persistent()
            ->send();
    }
}
