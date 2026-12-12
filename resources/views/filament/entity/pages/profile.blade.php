<x-filament-panels::page>
    @php
        $user = $this->getUser();

        $defaultPhoto = 'imagenes/perfiles/perfil_default.webp';

        $profilePhoto = filled($user->photo)
            ? $user->photo
            : $defaultPhoto;
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Columna izquierda: perfil --}}
        <x-filament::section class="lg:col-span-1">
            <div class="flex flex-col items-center space-y-3 text-center">
                <img
                    src="{{ Storage::disk('public')->url($profilePhoto) }}"
                    alt="{{ $user->getFilamentName() }}"
                    class="h-24 w-24 rounded-full object-cover shadow-sm ring-1 ring-gray-950/10 dark:ring-white/10"
                >

                <div class="space-y-1">
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                        {{ $user->getFilamentName() }}
                    </h2>

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $user->email }}
                    </p>

                    <div class="pt-1">
                        <x-filament::badge color="info">
                            {{ $this->getRoleLabel() }}
                        </x-filament::badge>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Columna derecha: datos personales --}}
        <x-filament::section
            heading="Datos personales"
            description="Información general de tu cuenta."
            class="lg:col-span-2"
        >
            <dl class="grid gap-6 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Estado:
                    </dt>
                    <dd class="mt-1">
                        @if ($user->status)
                            <x-filament::badge
                                :color="match ($user->status->value) {
                                    'active' => 'success',
                                    'inactive' => 'warning',
                                    'blocked' => 'danger',
                                    default => 'gray',
                                }"
                            >
                                {{ match ($user->status->value) {
                                    'active' => 'Activo',
                                    'inactive' => 'Inactivo',
                                    'blocked' => 'Bloqueado',
                                    default => 'Desconocido',
                                } }}
                            </x-filament::badge>
                        @else
                            —
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Teléfono:
                    </dt>
                    <dd class="mt-1 text-sm text-gray-950 dark:text-white">
                        {{ $user->formatted_phone ?: '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Email verificado:
                    </dt>
                    <dd class="mt-1 text-sm text-gray-950 dark:text-white">
                        {{ $user->email_verified_at?->timezone('Europe/Madrid')->translatedFormat('d \\d\\e F \\d\\e Y, H:i') ?? 'No verificado' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Último acceso:
                    </dt>
                    <dd class="mt-1 text-sm text-gray-950 dark:text-white">
                        {{ $user->last_login_at?->timezone('Europe/Madrid')->translatedFormat('d \\d\\e F \\d\\e Y, H:i') ?? '—' }}
                    </dd>
                </div>
            </dl>
        </x-filament::section>

        {{-- Editar datos personales --}}
        <x-filament::section
            heading="Editar datos personales"
            description="Actualiza tu teléfono y tu fotografía de perfil."
            class="lg:col-span-3"
        >
            <form wire:submit="updateProfile" class="space-y-6">
                {{ $this->profileForm }}

                <div class="flex justify-end">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-check"
                    >
                        Guardar cambios
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Seguridad --}}
        @if ($this->isDemoAccount())
            <x-filament::section
                heading="Seguridad"
                description="La cuenta demo utiliza credenciales compartidas."
                class="lg:col-span-3"
            >
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Por seguridad y para mantener disponible el acceso de demostración,
                    esta cuenta no permite modificar su contraseña.
                </p>
            </x-filament::section>
        @else
            <form wire:submit="changePassword" class="space-y-6 lg:col-span-3">
                {{ $this->form }}

                <div class="flex justify-end">
                    <x-filament::button
                        type="submit"
                        icon="heroicon-o-key"
                    >
                        Cambiar contraseña
                    </x-filament::button>
                </div>
            </form>
        @endif
    </div>
</x-filament-panels::page>
