<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <span class="eyebrow">Mis proyectos</span>
                <h2 class="heading mt-1">{{ auth()->user()->hasRole('profesor') ? 'Ideas Propias' : 'Mis ideas' }}</h2>
                <p class="subheading">Acá están las ideas que publicaste. Podés revisar su estado, adjuntos y postulaciones.</p>
            </div>
            @can('create', App\Models\ProjectIdea::class)
                <a href="{{ route('ideas.create') }}" class="btn-primary whitespace-nowrap">{{ auth()->user()->hasRole('profesor') ? 'Crear idea' : 'Nueva idea' }}</a>
            @endcan
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-3 px-4 py-6">
        @include('ideas._search', ['action' => route('ideas.mine'), 'ideas' => $ideas, 'tags' => $tags])
        @include('ideas._list', ['ideas' => $ideas, 'showProgress' => true, 'emptyMessage' => request()->filled('search') ? 'No se encontraron ideas tuyas con ese nombre.' : 'Todavía no publicaste ninguna idea.'])
    </div>
</x-app-layout>
