
<x-filament-widgets::widget>
    <x-filament::section>
        @if ($subscription)
            <x-slot name="heading">
                Calendario de pagos de la suscripción
            </x-slot>

            @if (auth()->user()?->is_platform_admin)
                <div class="mb-4">
                    <label class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            @checked($this->isPaidTwelveMonths())
                            wire:change="togglePaidTwelveMonths($event.target.checked)"
                            wire:loading.attr="disabled"
                            wire:target="togglePaidTwelveMonths"
                        >
                        <span class="text-sm font-medium">
                            Pagado 12 meses
                        </span>
                    </label>

                    <p class="mt-1 text-xs text-gray-500">
                        Cubre desde el mes actual hasta los próximos 11 meses.
                    </p>
                </div>
            @endif

            <div class="space-y-6">
                @foreach ($calendarYears as $yearData)
                    <div>
                        <h3 class="mb-3 text-base font-semibold">
                            {{ $yearData['year'] }}
                        </h3>

                        <div class="subscription-payment-calendar-grid">
                            @foreach ($yearData['months'] as $month)
                                <div
                                    wire:key="payment-month-{{ $month['key'] }}"
                                    class="rounded-lg border border-gray-200 p-2 text-center dark:border-gray-700"
                                >
                                    <div class="mb-2 text-sm font-medium">
                                        {{ ucfirst($month['label']) }}

                                        @if ($month['archived'])
                                            <span class="mt-1 block text-xs text-gray-500">
                                                Archivado
                                            </span>
                                        @endif
                                    </div>

                                    <x-filament::button
                                        size="sm"
                                        :color="$month['paid'] ? 'success' : ($month['locked'] ? 'gray' : $month['color'])"
                                        :outlined="! $month['paid'] && ! $month['locked']"
                                        :disabled="! auth()->user()?->is_platform_admin || $month['locked']"
                                        wire:click="toggleMonth({{ $month['year'] }}, {{ $month['month'] }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleMonth"
                                    >
                                        @if ($month['paid'])
                                            Pagado
                                        @elseif ($month['locked'])
                                            Sin suscripción
                                        @elseif ($month['month'] == now()->subMonth()->month
                                            && $month['year'] == now()->subMonth()->year)
                                            Pendiente ?
                                        @else
                                            Pendiente
                                        @endif
                                    </x-filament::button>

                                    @if ($month['paid'] && $month['amount'] !== null)
                                        <p class="mt-2 text-sm font-semibold text-success-600 dark:text-success-400">
                                            {{ number_format($month['amount'], 2, ',', '.') }} €
                                        </p>
                                    @endif

                                    @if ($month['recorded_at'])
                                        <p class="mt-2 text-xs text-gray-500">
                                            {{ $month['recorded_at']->timezone('Europe/Madrid')->format('d/m/Y H:i') }}
                                        </p>

                                        @if ($month['recorded_by'])
                                            <p class="mt-1 break-words text-xs text-gray-500">
                                                {{ $month['recorded_by'] }}
                                            </p>
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500">
                No hay un registro de pagos de suscripción que mostrar para esta entidad/plan.
            </p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
