<x-filament-panels::page>
    <div class="space-y-6">

        <x-filament::section>
            <x-slot name="heading">
                Validar una entrada
            </x-slot>

            <x-slot name="description">
                Selecciona la actividad, sesión y dispositivo antes de
                introducir el código de validación.
            </x-slot>

            <form wire:submit="validateTicket" class="space-y-5">

                <div>
                    <label for="activityId" class="fi-label">
                        Actividad
                    </label>

                    <select
                        id="activityId"
                        wire:model.live="activityId"
                        class="fi-input block w-full"
                    >
                        <option value="">Selecciona una actividad</option>

                        @foreach ($this->getActivities() as $activity)
                            <option value="{{ $activity->id }}">
                                {{ $activity->name_es }}
                            </option>
                        @endforeach
                    </select>

                    @error('activityId')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="sessionId" class="fi-label">
                        Sesión
                    </label>

                    <select
                        id="sessionId"
                        wire:model.live="sessionId"
                        @disabled(! $activityId)
                        class="fi-input block w-full"
                    >
                        <option value="">Selecciona una sesión</option>

                        @foreach ($this->getSessions() as $session)
                            <option value="{{ $session->id }}">
                                {{ $session->starts_at?->format('d/m/Y H:i') }}
                            </option>
                        @endforeach
                    </select>

                    @error('sessionId')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="validationDeviceId" class="fi-label">
                        Dispositivo de validación
                    </label>

                    <select
                        id="validationDeviceId"
                        wire:model.live="validationDeviceId"
                        class="fi-input block w-full"
                    >
                        <option value="">Selecciona un dispositivo</option>

                        @foreach ($this->getValidationDevices() as $device)
                            <option value="{{ $device->id }}">
                                {{ $device->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('validationDeviceId')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="validationToken" class="fi-label">
                        Código de validación
                    </label>

                    <input
                        id="validationToken"
                        type="text"
                        wire:model="validationToken"
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        class="fi-input block w-full"
                        placeholder="Introduce o escanea el código"
                    />

                    @error('validationToken')
                        <p class="mt-1 text-sm text-danger-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <x-filament::button
                    type="submit"
                    icon="heroicon-o-qr-code"
                    wire:loading.attr="disabled"
                    wire:target="validateTicket"
                >
                    Validar entrada
                </x-filament::button>

            </form>
        </x-filament::section>

        @if ($result !== null)
            <x-filament::section>
                <div class="space-y-3">

                    <x-filament::badge :color="$this->resultColor()">
                        {{ $this->resultLabel() }}
                    </x-filament::badge>

                    <div>
                        <p class="text-sm text-gray-500">
                            Código de entrada
                        </p>
                        <p class="font-semibold">
                            {{ $resultTicketCode }}
                        </p>
                    </div>

                    @if ($resultHolderName)
                        <div>
                            <p class="text-sm text-gray-500">
                                Titular
                            </p>
                            <p class="font-medium">
                                {{ $resultHolderName }}
                            </p>
                        </div>
                    @endif

                    @if ($resultSession)
                        <div>
                            <p class="text-sm text-gray-500">
                                Sesión seleccionada
                            </p>
                            <p class="font-medium">
                                {{ $resultSession }}
                            </p>
                        </div>
                    @endif

                </div>
            </x-filament::section>
        @endif

    </div>
</x-filament-panels::page>
