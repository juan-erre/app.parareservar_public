<?php

namespace App\Filament\Entity\Pages;

use App\Actions\ChangeUserPassword;
use App\Enums\RoleName;
use App\Http\Middleware\SetFilamentEntityContext;
use App\Models\Entity;
use App\Models\User;
use App\Notifications\EntitySubscriptionExpired;
use App\Notifications\EntitySubscriptionPaymentPending;
use App\Notifications\EntityTicketPaymentReceived;
use App\Services\AccessibleEntityService;
use App\Services\UpdateOwnProfileService;
use App\Support\DemoAccount;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\Permission\PermissionRegistrar;

class Profile extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.entity.pages.profile';

    protected static ?string $title = 'Perfil';

    public ?array $data = [];

    public ?array $profileData = [];

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User || $user->is_platform_admin) {
            return false;
        }

        return app(AccessibleEntityService::class)
            ->queryFor($user)
            ->exists();
    }

    public function getUser(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    public function isDemoAccount(): bool
    {
        return DemoAccount::matches($this->getUser());
    }

    public function mount(): void
    {
        $this->profileForm->fill([
            'phone' => $this->getUser()->formatted_phone,
            'photo' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Seguridad')
                    ->description(
                        'Cambia la contraseña de acceso a tu cuenta.',
                    )
                    ->schema([
                        TextInput::make('current_password')
                            ->label('Contraseña actual')
                            ->password()
                            ->revealable()
                            ->required()
                            ->currentPassword()
                            ->validationMessages([
                                'required' => 'Debes introducir tu contraseña actual.',
                                'current_password' => 'La contraseña actual no es correcta.',
                            ])
                            ->autocomplete('current-password'),

                        TextInput::make('new_password')
                            ->label('Nueva contraseña')
                            ->password()
                            ->revealable()
                            ->required()
                            ->rule(
                                Password::min(12)
                                    ->letters()
                                    ->mixedCase()
                                    ->numbers()
                                    ->uncompromised(),
                            )
                            ->validationAttribute('nueva contraseña')
                            ->autocomplete('new-password'),

                        TextInput::make('new_password_confirmation')
                            ->label('Confirmar nueva contraseña')
                            ->password()
                            ->revealable()
                            ->required()
                            ->same('new_password')
                            ->validationMessages([
                                'required' => 'Debes confirmar la nueva contraseña.',
                                'same' => 'Las contraseñas no coinciden.',
                            ])
                            ->autocomplete('new-password'),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function profileForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('')
                    ->schema([
                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->placeholder('+34 600 000 000')
                            ->maxLength(16)
                            ->nullable()
                            ->regex('/^[0-9+\s().-]+$/')
                            ->validationMessages([
                                'regex' => 'El teléfono solo puede contener números, espacios y símbolos telefónicos (+, -, (, ) y .).',
                            ]),

                        FileUpload::make('photo')
                            ->label('Fotografía de perfil')
                            ->image()
                            ->imageEditor()
                            ->imageCropAspectRatio('1:1')
                            ->disk('public')
                            ->directory('imagenes/perfiles')
                            ->visibility('public')
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ])
                            ->maxSize(5120)
                            ->nullable()
                            ->saveUploadedFileUsing(
                                function (
                                    TemporaryUploadedFile $file,
                                ): string {
                                    return $file->store(
                                        'imagenes/perfiles',
                                        'public',
                                    );
                                },
                            ),
                    ])
                    ->columns(1),
            ])
            ->statePath('profileData');
    }

    public function changePassword(
        ChangeUserPassword $changeUserPassword,
    ): void {
        abort_if(
            $this->isDemoAccount(),
            403,
            'La cuenta de demostración no permite cambiar la contraseña.',
        );

        $state = $this->form->getState();

        $changeUserPassword->execute(
            user: $this->getUser(),
            currentPassword: $state['current_password'],
            newPassword: $state['new_password'],
        );

        $this->form->fill();

        Notification::make()
            ->success()
            ->title('Contraseña actualizada')
            ->body('Tu contraseña se ha cambiado correctamente.')
            ->send();
    }

    public function updateProfile(
        UpdateOwnProfileService $updateOwnProfileService,
    ): void {
        $data = $this->profileForm->getState();

        // Un campo vacío significa conservar la fotografía actual.
        if (blank($data['photo'] ?? null)) {
            unset($data['photo']);
        }

        $updateOwnProfileService->execute(
            $this->getUser(),
            $data,
        );

        $this->profileForm->fill([
            'phone' => $this->getUser()->formatted_phone,
            'photo' => null,
        ]);

        Notification::make()
            ->success()
            ->title('Perfil actualizado')
            ->body('Tus datos personales se han actualizado correctamente.')
            ->send();
    }

    public function getRoleLabel(): string
    {
        $user = $this->getUser();

        if ($user->is_platform_admin) {
            return 'Administrador de plataforma';
        }

        $entityId = app(TenantContext::class)->id();

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = getPermissionsTeamId();

        try {
            setPermissionsTeamId($entityId);

            $user->unsetRelation('roles');

            $role = $user->roles()
                ->where('model_has_roles.team_id', $entityId)
                ->where('roles.team_id', $entityId)
                ->first();

            return match ($role?->name) {
                RoleName::Owner->value => 'Propietario',
                RoleName::Admin->value => 'Administrador',
                RoleName::Manager->value => 'Gerente',
                RoleName::Staff->value => 'Personal',
                default => 'Sin rol asignado',
            };
        } finally {
            setPermissionsTeamId($previousTeamId);
            $registrar->forgetCachedPermissions();
        }
    }

    public function getActiveEntity(): ?Entity
    {
        $user = $this->getUser();

        $entityId = session(
            SetFilamentEntityContext::SESSION_KEY,
        );

        if ($entityId === null) {
            return null;
        }

        return app(AccessibleEntityService::class)
            ->queryFor($user)
            ->find($entityId);
    }
}
