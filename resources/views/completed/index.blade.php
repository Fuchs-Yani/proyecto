<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <span class="eyebrow">Galería</span>
                <h2 class="heading mt-1">Proyectos terminados</h2>
                <p class="subheading">Proyectos entregados, documentados y aprobados por el equipo docente.</p>
            </div>
            <span class="badge badge-accent">{{ $projects->total() }} {{ $projects->total() === 1 ? 'proyecto' : 'proyectos' }}</span>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4 px-4 py-6">
        <x-flash-toast />

        <form method="GET" action="{{ route('completed.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="search" value="{{ request('search') }}" spellcheck="false"
                placeholder="Buscar por proyecto o beneficiario…"
                class="field w-full sm:w-80" />
            <button class="btn-primary">Buscar</button>
            @if (request()->filled('search'))
                <a href="{{ route('completed.index') }}" class="btn-ghost">Limpiar</a>
            @endif
        </form>

        @if (request()->filled('search'))
            <p class="text-sm text-neutral-500">Resultados para «{{ request('search') }}»: {{ $projects->total() }}.</p>
        @endif

        @if ($projects->isEmpty())
            <div class="panel p-10 text-center">
                <p class="text-sm text-neutral-500">
                    {{ request()->filled('search')
                        ? 'No se encontraron proyectos terminados con ese criterio.'
                        : 'Todavía no hay proyectos terminados.' }}
                </p>
            </div>
        @else
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($projects as $project)
                    @php
                        $imageUrl = $project->deliverableUrls()['final_image'];
                        $teamCount = $project->assignments
                            ->whereIn('status', \App\Models\Assignment::TEAM_STATUSES)
                            ->count();
                    @endphp

                    <a href="{{ route('completed.show', $project) }}"
                        class="panel group flex flex-col overflow-hidden transition hover:border-accent/30 hover:shadow-lg hover:shadow-black/30">
                        <div class="relative aspect-video overflow-hidden bg-gradient-to-br from-accent/15 via-ink-850 to-aqua/10">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="Sistema terminado: {{ $project->title }}"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                            @else
                                <div class="flex h-full items-center justify-center">
                                    <span class="text-3xl font-black text-amber-700/70">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($project->title, 0, 2)) }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col gap-2 p-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold leading-snug text-neutral-900 transition group-hover:text-amber-700">{{ $project->title }}</h3>
                                    <span class="badge badge-accent">Terminado ✓</span>
                                </div>
                                <p class="mt-1 text-xs text-neutral-500">
                                    Beneficiario: {{ $project->organizer->name ?? 'Sin datos' }}
                                </p>
                            </div>

                            <p class="text-sm text-neutral-500">{{ \Illuminate\Support\Str::limit($project->description, 140) }}</p>

                            <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200 pt-2 text-xs text-neutral-500">
                                <span>{{ $teamCount }} {{ $teamCount === 1 ? 'integrante' : 'integrantes' }}</span>
                                <span>
                                    @if ($project->completed_at)
                                        Finalizado el {{ $project->completed_at->format('d/m/Y') }}
                                    @else
                                        Terminado
                                    @endif
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pt-1">{{ $projects->links() }}</div>
        @endif
    </div>
</x-app-layout>
