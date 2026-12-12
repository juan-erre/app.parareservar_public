<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($this->getEntities() as $entity)
            <x-filament::section>
                <div class="flex items-center justify-between gap-4">
                    <div>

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

                        <h2 class="text-lg font-semibold">
                            {{ $entity->name }}
                        </h2>
                        
                        @if ($entity->contact_person)
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                {{ $entity->contact_person }}
                            </p>
                        @endif
  
                    </div>

                    <x-filament::button
                        wire:click="selectEntity({{ $entity->id }})"
                    >
                        Seleccionar
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>