<x-app-layout>
    <x-slot name="header">
        <div>
            <span class="eyebrow">Seguimiento</span>
            <h2 class="heading mt-1">Avances</h2>
            <p class="subheading">Revisá los avances enviados por los alumnos y aprobá los que estén listos.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4 px-4 py-6">
        <x-flash-toast />

        @forelse ($ideas as $idea)
            <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-ink-850">
                <header class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-200 bg-neutral-50 px-4 py-3">
                    <div class="min-w-0">
                        <a href="{{ route('ideas.show', $idea) }}" class="font-bold text-neutral-900 hover:text-amber-700">{{ $idea->title }}</a>
                        <p class="text-sm text-neutral-500">
                            Beneficiario: {{ $idea->organizer->name ?? '—' }}
                            · {{ $idea->total_updates_count }} {{ $idea->total_updates_count === 1 ? 'avance' : 'avances' }}
                        </p>
                    </div>
                    <span class="badge {{ $idea->pending_updates_count > 0 ? 'badge-amber' : 'badge-accent' }}">
                        {{ $idea->pending_updates_count }} {{ $idea->pending_updates_count === 1 ? 'pendiente' : 'pendientes' }}
                    </span>
                </header>

                <div class="space-y-3 p-4">
                    @foreach ($idea->updates->sortBy(fn ($update) => $update->isPending() ? 0 : 1) as $update)
                        <x-progress-card :update="$update" :show-approve="true" />
                    @endforeach
                </div>
            </section>
        @empty
            <div class="panel px-4 py-8 text-center text-sm text-neutral-500">
                Todavía no hay avances enviados por los alumnos.
            </div>
        @endforelse

        @if ($ideas->hasPages())
            <div>{{ $ideas->links() }}</div>
        @endif
    </div>
</x-app-layout>
