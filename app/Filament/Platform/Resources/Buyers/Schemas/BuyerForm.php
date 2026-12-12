<?php

namespace App\Filament\Platform\Resources\Buyers\Schemas;

use App\Enums\Locale;
use App\Enums\UserStatus;
use App\Models\User;
use App\Support\UserData;
use App\Support\UserPasswordRules;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class BuyerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del usuario')
                    ->schema([

                        FileUpload::make('photo')
                            ->label('Foto')
                            ->image()
                            ->imageEditor()
                            ->imageCropAspectRatio('1:1')
                            ->disk('public')
                            ->directory('imagenes/perfiles')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->nullable()
                            ->saveUploadedFileUsing(
                                function (TemporaryUploadedFile $file): string {
                                    return $file->store(
                                        'imagenes/perfiles',
                                        'public',
                                    );
                                },
                            )
                            ->columnSpanFull(),

                        TextInput::make('first_name')
                            ->label('Nombre')
                            ->required()
                            ->rules(UserData::nameRules())
                            ->validationMessages(UserData::validationMessages())
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => UserData::normalizeName($state),
                            ),

                        TextInput::make('last_name')
                            ->label('Apellidos')
                            ->required()
                            ->rules(UserData::lastNameRules())
                            ->validationMessages(UserData::validationMessages())
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => UserData::normalizeLastName($state),
                            ),

                        TextInput::make('email')
                            ->label('Email')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->rules(
                                fn (string $operation): array => $operation === 'create'
                                    ? [
                                        ...UserData::emailRules(),
                                        function (
                                            string $attribute,
                                            mixed $value,
                                            \Closure $fail,
                                        ): void {
                                            $email = UserData::normalizeEmail(
                                                (string) $value,
                                            );

                                            $exists = User::query()
                                                ->whereNull('deleted_at')
                                                ->whereRaw(
                                                    'LOWER(TRIM(email)) = ?',
                                                    [$email],
                                                )
                                                ->exists();

                                            if ($exists) {
                                                $fail(
                                                    'Ya existe un usuario registrado con este correo electrónico.',
                                                );
                                            }
                                        },
                                    ]
                                    : [],
                            )
                            ->validationMessages(UserData::emailMessages())
                            ->maxLength(255)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string =>
                                    filled($state)
                                        ? UserData::normalizeEmail($state)
                                        : $state,
                            )
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated(fn (string $operation): bool => $operation !== 'edit'),

                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->placeholder('+34 600 000 000')
                            ->maxLength(16)
                            ->nullable()
                            ->rules(UserData::phoneRules())
                            ->validationMessages(UserData::phoneMessages())
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string =>
                                    UserData::normalizePhone($state),
                            ),

                        Select::make('locale')
                            ->label('Idioma')
                            ->options([
                                Locale::Es->value => 'Español',
                                Locale::En->value => 'Inglés',
                            ])
                            ->default(Locale::Es->value)
                            ->required()
                            ->hidden(),

                        Select::make('status')
                            ->label('Estado')
                            ->options(
                                fn (?User $record): array => match ($record?->status) {
                                    null, UserStatus::Inactive => [
                                        UserStatus::Inactive->value => 'Inactivo (pendiente de verificación)',
                                        UserStatus::Blocked->value => 'Bloqueado',
                                    ],
                                    default => [
                                        UserStatus::Active->value => 'Activo',
                                        UserStatus::Blocked->value => 'Bloqueado',
                                    ],
                                },
                            )
                            ->default(
                                fn (?User $record): string =>
                                    $record?->status->value
                                        ?? UserStatus::Inactive->value,
                            )
                            ->disabled(
                                fn (string $operation): bool => $operation === 'create',
                            )
                            ->dehydrated(
                                fn (string $operation): bool => $operation !== 'create',
                            )
                            ->required(),

                    ])
                    ->columns(2),

                Section::make('Contraseña')
                    ->description(
                        'La contraseña debe tener al menos 12 caracteres, incluir mayúsculas, minúsculas y números, y no aparecer en filtraciones de datos. Al editar, déjala vacía si no deseas cambiarla.',
                    )
                    ->schema([

                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->required(
                                fn (string $operation): bool =>
                                    $operation === 'create',
                            )
                            ->rules(
                                fn (string $operation): array => $operation === 'create'
                                    ? [
                                        'required',
                                        ...UserPasswordRules::rules(),
                                    ]
                                    : [
                                        'nullable',
                                        ...UserPasswordRules::rules(),
                                    ],
                            )
                            ->validationMessages(UserPasswordRules::messages())
                            ->dehydrated(
                                fn (?string $state): bool => filled($state),
                            )
                            ->confirmed(),

                        TextInput::make('password_confirmation')
                            ->label('Confirmar contraseña')
                            ->password()
                            ->revealable()
                            ->required(
                                fn (string $operation): bool =>
                                    $operation === 'create',
                            )
                            ->dehydrated(false),

                    ])
                    ->columns(2),
            ]);
    }
}
