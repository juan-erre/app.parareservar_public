<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($this->getEntities() as $entity)
            <div
                class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900"
            >

                @if ($entity->logo)
                    <div>
                        <img
                            src="{{ Storage::disk('public')->url($entity->logo) }}"
                            alt="{{ $entity->name }}"
                            class="h-14 w-14 rounded-full object-cover shadow-sm ring-1 ring-gray-950/10 dark:ring-white/10"
                        >
                    </div>
                @else
                    <div class="flex h-24 w-24 items-center justify-center rounded-full bg-gray-100 text-2xl font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 ring-1 ring-gray-950/10 dark:ring-white/10">
                        Logo: {{ $entity->name }}
                    </div>
                @endif

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                            {{ $entity->name }}
                        </h2>

                    </div>

                    <x-filament::icon
                        icon="heroicon-o-building-office-2"
                        class="h-6 w-6 text-primary-600"
                    />
                </div>

                <div class="mt-6">
                    <x-filament::button
                        wire:click="selectEntity({{ $entity->id }})"
                        wire:loading.attr="disabled"
                    >
                        Entrar
                    </x-filament::button>
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>