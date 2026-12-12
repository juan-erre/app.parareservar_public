<x-filament-panels::page>
    <div class="space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold">
                    {{ $this->activity->name_es }}
                </h2>

                <p class="text-sm text-gray-500">
                    Gestiona las sesiones configuradas para esta actividad.
                </p>
            </div>

            <x-filament::button
                :href="\App\Filament\Entity\Resources\ActivitySessions\ActivitySessionResource::getUrl()"
                color="gray"
                icon="heroicon-o-arrow-left"
                tag="a"
            >
                Volver a actividades
            </x-filament::button>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
