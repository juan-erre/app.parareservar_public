<div
    style="position: fixed; top: 1.25rem; left: 50%; transform: translateX(-50%); z-index: 9999; width: max-content; max-width: 70vw;"
    class="flex items-center justify-center gap-4"
>
    <span class="max-w-[40vw] truncate text-sm font-semibold text-gray-700 dark:text-gray-200 text-center">
        {{ $contextName }}
    </span>

    @if (auth()->check() && auth()->user()->is_platform_admin && filament()->getCurrentPanel()?->getId() === 'entity')
        <a
            href="{{ url('/plataforma') }}"
            class="whitespace-nowrap text-sm font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300"
        >
            Volver a Plataforma
        </a>
    @endif
</div>
