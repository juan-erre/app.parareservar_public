<x-filament-panels::page>
    @php
        $user = $this->getUser();
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Columna Izquierda: Perfil de usuario --}}
        <x-filament::section class="lg:col-span-1">
            <div class="flex flex-col items-center text-center space-y-3">

                @if ($user->photo)
                    <div>
                        <img
                            src="{{ Storage::disk('public')->url($user->photo) }}"
                            alt="{{ $user->getFilamentName() }}"
                            class="h-24 w-24 rounded-full object-cover shadow-sm ring-1 ring-gray-950/10 dark:ring-white/10"
                        >
                    </div>
                @else
                    <div class="flex h-24 w-24 items-center justify-center rounded-full bg-gray-100 text-2xl font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 ring-1 ring-gray-950/10 dark:ring-white/10">
                        {{ mb_strtoupper(mb_substr($user->first_name, 0, 1)) }}
                    </div>
                @endif

                <div class="space-y-1">
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                        {{ $user->getFilamentName() }}
                    </h2>

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $user->email }}
                    </p>
                </div>

                @if ($user->is_platform_admin)
                    <div class="pt-1">
                        <x-filament::badge color="info">
                            Administrador de plataforma
                        </x-filament::badge>
                    </div>
                @endif
            </div>
        </x-filament::section>

        {{-- Columna Derecha: Datos personales --}}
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
                        {{ $user->email_verified_at?->timezone('Europe/Madrid')->translatedFormat('d \d\e F \d\e Y, H:i') ?? 'No verificado' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                        Último acceso:
                    </dt>
                    <dd class="mt-1 text-sm text-gray-950 dark:text-white">
                        {{ $user->last_login_at?->timezone('Europe/Madrid')->translatedFormat('d \d\e F \d\e Y, H:i') ?? '—' }}
                    </dd>
                </div>
            </dl>
        </x-filament::section>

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

        {{-- Fila Inferior: Seguridad (Ocupa las 3 columnas y el grid aplica el espacio automáticamente) --}}
        <x-filament::section
            heading="Seguridad"
            description="Cambia la contraseña de acceso a tu cuenta de plataforma."
            class="lg:col-span-3"
        >
            <form wire:submit="changePassword" class="space-y-6">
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
        </x-filament::section>
    </div>
</x-filament-panels::page>