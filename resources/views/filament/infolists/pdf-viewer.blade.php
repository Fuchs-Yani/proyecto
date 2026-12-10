@props([
    'url' => null,
    'title' => 'Documento PDF',
])

<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
            {{ $url ? 'Vista previa del documento' : 'Documento no adjunto' }}
        </span>

        @if ($url)
            <a href="{{ $url }}" target="_blank" rel="noopener"
                class="text-sm font-semibold text-primary-600 underline underline-offset-2 hover:text-primary-500 dark:text-primary-400">
                Abrir en pestaña nueva ↗
            </a>
        @endif
    </div>

    @if ($url)
        <iframe src="{{ $url }}#view=FitH" title="{{ $title }}"
            class="h-[560px] w-full rounded-xl border border-gray-200 bg-white dark:border-white/10"></iframe>
    @else
        <div class="flex h-40 items-center justify-center rounded-xl border border-dashed border-gray-300 px-4 text-center text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
            El documento de {{ strtolower($title) }} no está adjunto.
        </div>
    @endif
</div>
