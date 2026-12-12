<x-filament-panels::page>
    @php
        $unreadNotificationsCount = $this->getUnreadEntityNotificationsCount();
        $notificationsUrl = $this->getNotificationsUrl();
        $reservationsCount = $this->getReservationsCount();
    @endphp

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

        {{-- Tarjeta de notificaciones --}}
        <a
            href="{{ $notificationsUrl }}"
            class="block rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-primary-500 dark:border-gray-700 dark:bg-gray-900"
        >
            <div class="flex items-center gap-3">
                <x-heroicon-o-bell class="h-8 w-8 text-primary-600 dark:text-primary-400" />

                <div>
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                        Notificaciones
                    </h2>

                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        @if ($unreadNotificationsCount > 0)
                            Tienes {{ $unreadNotificationsCount }}
                            {{ $unreadNotificationsCount === 1 ? 'notificación sin leer' : 'notificaciones sin leer' }}.
                        @else
                            No tienes notificaciones pendientes de leer.
                        @endif
                    </p>
                </div>
            </div>

            <div class="mt-4">
                <span class="text-sm font-medium text-primary-600 dark:text-primary-400">
                    Consultar notificaciones →
                </span>
            </div>
        </a>

        {{-- Tarjeta de reservas --}}
        <div
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900"
        >
            <div class="flex items-center gap-3">
                <x-heroicon-o-calendar-days class="h-8 w-8 text-primary-600 dark:text-primary-400" />

                <div>
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                        Reservas totales
                    </h2>

                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Reservas registradas en esta entidad.
                    </p>
                </div>
            </div>

            <div class="mt-4">
                <span class="text-3xl font-bold text-gray-950 dark:text-white">
                    {{ number_format($reservationsCount, 0, ',', '.') }}
                </span>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $reservationsCount === 1 ? 'Reserva registrada' : 'Reservas registradas' }}
                </p>
            </div>
        </div>

    </div>
</x-filament-panels::page>
