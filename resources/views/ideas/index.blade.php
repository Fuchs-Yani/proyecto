<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                @auth
                    @if (auth()->user()->hasAnyRole(['profesor', 'admin']))
                        <span class="eyebrow">Gestión</span>
                        <h2 class="heading mt-1">Proyectos</h2>
                        <p class="subheading">Analizá cada idea y definí cuántos alumnos pueden participar.</p>
                    @else
                        <span class="eyebrow">Explorar</span>
                        <h2 class="heading mt-1">Ideas disponibles</h2>
                        <p class="subheading">Rol: {{ auth()->user()->roleLabel() }}</p>
                    @endif
                @else
                    <span class="eyebrow">Galería</span>
                    <h2 class="heading mt-1">Proyectos terminados</h2>
                    <p class="subheading">Explorá proyectos desarrollados por estudiantes</p>
                @endauth
            </div>
            @can('create', App\Models\ProjectIdea::class)
                <a href="{{ route('ideas.create') }}" class="btn-primary whitespace-nowrap">Nueva idea</a>
            @endcan
        </div>
    </x-slot>
    @php
        $hasExtraFilters = request()->filled('tag') || request()->filled('status') || request()->filled('year');

        $emptyMessage = request()->filled('search')
            ? ($hasExtraFilters ? 'No se encontraron proyectos con esos filtros.' : 'No se encontraron ideas con ese nombre.')
            : ($hasExtraFilters ? 'No se encontraron proyectos con esos filtros.' : null);
    @endphp

    <div class="mx-auto max-w-6xl space-y-3 px-4 py-6">
        @include('ideas._search', ['action' => route('ideas.index'), 'ideas' => $ideas, 'tags' => $tags, 'years' => $years])
        @include('ideas._list', [
            'ideas' => $ideas,
            'emptyMessage' => $emptyMessage,
        ])
    </div>
</x-app-layout>
