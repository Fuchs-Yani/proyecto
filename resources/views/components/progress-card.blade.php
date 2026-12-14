@props([
    'update',
    'showApprove' => false,
    'showStudent' => true,
    'showRepository' => true,
])

@php
    $approved = $update->isApproved();
    $rejected = $update->isRejected();
@endphp

<article id="avance-{{ $update->id }}" class="space-y-3 rounded-xl border border-neutral-200 bg-neutral-50 p-4">
    <header class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2 text-sm text-neutral-500">
            @if ($showStudent && $update->student)
                <x-avatar :user="$update->student" size="h-7 w-7" />
                <span class="font-semibold text-neutral-900">{{ $update->student->name }}</span>
                <span aria-hidden="true" class="text-neutral-500">·</span>
            @endif
            <time datetime="{{ $update->created_at?->toIso8601String() }}">
                {{ $update->created_at?->format('d/m/Y H:i') }}
            </time>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($update->stage)
                <span class="badge">
                    {{ $update->stageLabel() }}
                </span>
            @endif

            <span class="badge {{ $approved ? 'badge-accent' : ($rejected ? 'badge-coral' : 'badge-amber') }}">
                {{ $approved ? 'Aprobado' : ($rejected ? 'Rechazado' : 'Pendiente de revisión') }}
            </span>
        </div>
    </header>

    <p class="whitespace-pre-line text-sm text-neutral-700">{{ $update->description }}</p>

    @if ($showRepository && $update->repository_url)
        <p class="text-sm">
            <span class="text-neutral-500">Repositorio:</span>
            <a href="{{ $update->repository_url }}" target="_blank" rel="noopener noreferrer"
                class="break-all text-cyan-700 underline underline-offset-2 hover:text-neutral-900">{{ $update->repository_url }}</a>
        </p>
    @endif

    @if ($update->images->isNotEmpty())
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach ($update->images as $image)
                <a href="{{ $image->url() }}" target="_blank" rel="noopener noreferrer"
                    class="block overflow-hidden rounded-lg border border-neutral-200 bg-neutral-50"
                    title="{{ $image->original_name }}">
                    <img src="{{ $image->url() }}" alt="Imagen del avance: {{ $image->original_name }}"
                        class="h-32 w-full object-cover transition duration-300 hover:scale-[1.02]">
                </a>
            @endforeach
        </div>
    @endif

    @if ($showApprove && $update->isPending())
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <form method="POST" action="{{ route('progress.approve', $update) }}">
                @csrf
                @method('PATCH')
                <button class="btn-primary">
                    Aprobar avance
                </button>
            </form>
            <form method="POST" action="{{ route('progress.reject', $update) }}"
                onsubmit="return confirm('¿Rechazar este avance? El alumno podrá enviar uno nuevo.');">
                @csrf
                @method('PATCH')
                <button class="btn-danger">
                    Rechazar avance
                </button>
            </form>
        </div>
    @endif

    @if ($approved && $update->approved_at)
        <p class="text-xs text-neutral-500">
            Aprobado el {{ $update->approved_at->format('d/m/Y H:i') }}@if ($update->approver) por {{ $update->approver->name }}@endif.
        </p>
    @elseif ($rejected)
        <p class="text-xs text-neutral-500">
            Rechazado el {{ $update->updated_at?->format('d/m/Y H:i') }}. Podés enviar un nuevo avance.
        </p>
    @endif
</article>
