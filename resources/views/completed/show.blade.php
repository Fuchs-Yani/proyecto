<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <span class="eyebrow">Proyecto terminado</span>
                <h2 class="heading mt-1">{{ $projectIdea->title }}</h2>
                <p class="subheading">
                    Beneficiario: {{ $projectIdea->organizer->name ?? 'Sin datos' }}
                    @if ($projectIdea->completed_at)
                        · Finalizado el {{ $projectIdea->completed_at->format('d/m/Y') }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge badge-accent">Terminado ✓</span>
                <a href="{{ route('completed.index') }}" class="btn-ghost px-3 py-1.5">Volver a la galería</a>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4 px-4 py-6">
        <x-flash-toast />

        @if ($deliverables['final_image'])
            <figure class="panel overflow-hidden">
                <a href="{{ $deliverables['final_image'] }}" target="_blank" rel="noopener"
                    class="group block bg-ink-900">
                    <img src="{{ $deliverables['final_image'] }}"
                        alt="Sistema terminado: {{ $projectIdea->title }}"
                        class="max-h-[560px] w-full object-contain transition group-hover:opacity-95">
                </a>
                <figcaption class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200 px-4 py-2.5 text-xs text-neutral-500">
                    <span>Imagen del sistema final.</span>
                    <a href="{{ $deliverables['final_image'] }}" target="_blank" rel="noopener"
                        class="text-amber-700 underline underline-offset-2 hover:text-neutral-900">Abrir en pestaña nueva</a>
                </figcaption>
            </figure>
        @else
            <div class="panel flex flex-col items-center gap-2 p-10 text-center">
                <span class="text-3xl font-black text-amber-700/60">
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($projectIdea->title, 0, 2)) }}
                </span>
                <p class="text-sm text-neutral-500">
                    @if ($deliverySettings->final_image)
                        No se cargó una imagen final.
                    @else
                        Imagen final: no requerida / no cargada.
                    @endif
                </p>
            </div>
        @endif

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="panel space-y-3 p-5 lg:col-span-2">
                <h3 class="text-sm font-bold text-neutral-900">Sobre el proyecto</h3>
                <p class="whitespace-pre-line text-sm text-neutral-700">{{ $projectIdea->description }}</p>

                @if ($projectIdea->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($projectIdea->tags as $tag)
                            <span class="badge">#{{ $tag->name }}</span>
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="space-y-4">
                <section class="panel space-y-3 p-5">
                    <h3 class="text-sm font-bold text-neutral-900">Equipo</h3>
                    @forelse ($team as $member)
                        <div class="flex items-center gap-2 border-b border-neutral-200 pb-2 last:border-0 last:pb-0">
                            <x-avatar :user="$member" size="h-8 w-8" />
                            <div class="min-w-0">
                                <p class="truncate text-sm text-neutral-800">{{ $member->name }}</p>
                                @if ($member->career_year)
                                    <p class="text-xs text-neutral-500">{{ $member->career_year }}° año</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-neutral-500">Sin integrantes registrados.</p>
                    @endforelse
                </section>

                <section class="panel space-y-3 p-5">
                    <h3 class="text-sm font-bold text-neutral-900">Enlaces y entregables</h3>
                    @if ($projectIdea->repository_url)
                        <a href="{{ $projectIdea->repository_url }}" target="_blank" rel="noopener"
                            class="flex items-center justify-between gap-2 rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm text-neutral-700 transition hover:border-accent/30 hover:text-amber-700">
                            <span class="truncate">Repositorio del proyecto</span>
                            <span class="shrink-0 text-xs">↗</span>
                        </a>
                    @else
                        <p class="text-sm text-neutral-500">
                            Repositorio: {{ $deliverySettings->repository ? 'no informado.' : 'no requerido / no cargado.' }}
                        </p>
                    @endif

                    @foreach ([
                        'requirements_pdf' => 'Documento de requerimientos',
                        'tests_pdf' => 'Informe de pruebas',
                    ] as $key => $label)
                        @if ($deliverables[$key])
                            <a href="{{ $deliverables[$key] }}" target="_blank" rel="noopener"
                                class="flex items-center justify-between gap-2 rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm text-neutral-700 transition hover:border-accent/30 hover:text-amber-700">
                                <span class="truncate">{{ $label }} (PDF)</span>
                                <span class="shrink-0 text-xs">↗</span>
                            </a>
                        @else
                            <p class="text-sm text-neutral-500">
                                {{ $label }}: {{ $deliverySettings->$key ? 'no cargado.' : 'no requerido / no cargado.' }}
                            </p>
                        @endif
                    @endforeach
                </section>
            </aside>
        </div>

        @php
            $approvedUpdates = $projectIdea->updates
                ->where('status', \App\Models\ProjectUpdate::STATUS_APPROVED)
                ->sortBy('approved_at');
        @endphp

        @if ($approvedUpdates->isNotEmpty())
            <x-project-progress
                :updates="$approvedUpdates"
                title="Progreso final"
                subtitle="Etapas aprobadas por el equipo docente." />
        @endif
    </div>
</x-app-layout>
