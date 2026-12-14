<x-app-layout>
    <x-slot name="header">
        <span class="eyebrow">Seguimiento</span>
        <h2 class="heading mt-1">
            @role('student') Mis postulaciones @elserole('beneficiario') Postulaciones recibidas @else Todas las postulaciones @endrole
        </h2>
    </x-slot>
    <div class="mx-auto max-w-6xl space-y-3 px-4 py-6">
        <x-flash-toast />

        @php
            $statusLabels = ['applied' => 'Postulados', 'accepted' => 'Aceptados', 'rejected' => 'Rechazados', 'in_progress' => 'En progreso', 'completed' => 'Completados', 'withdrawn' => 'Abandonados'];
            $statusBadges = ['applied' => 'badge-amber', 'accepted' => 'badge-accent', 'rejected' => 'badge-coral', 'in_progress' => 'badge-aqua', 'completed' => 'badge', 'withdrawn' => 'badge-coral'];
        @endphp

        <form method="GET" action="{{ route('assignments.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="search" name="search" value="{{ request('search') }}" spellcheck="false"
                placeholder="Buscar por proyecto, alumno o email…"
                class="field w-full sm:w-96" />
            <button class="btn-primary">Buscar</button>
            @if (request()->filled('search'))
                <a href="{{ route('assignments.index', $status ? ['status' => $status] : []) }}" class="btn-ghost">Limpiar</a>
            @endif
        </form>

        @if ($status)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-neutral-200 bg-neutral-50 px-4 py-2.5 text-sm text-neutral-500">
                <span>Mostrando postulaciones: <b class="text-neutral-800">{{ $statusLabels[$status] ?? $status }}</b>.</span>
                <a href="{{ route('assignments.index') }}" class="text-amber-700 underline underline-offset-2 hover:text-neutral-900">Quitar filtro</a>
            </div>
        @endif

        @if (request()->filled('search'))
            <p class="text-sm text-neutral-500">Resultados para «{{ request('search') }}»: {{ $assignments->total() }}.</p>
        @endif

        @forelse($assignments as $a)
            <div id="postulacion-{{ $a->id }}" class="panel space-y-3 p-4 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('ideas.show', $a->projectIdea) }}" class="font-bold text-neutral-900 hover:text-amber-700">{{ $a->projectIdea->title ?? '-' }}</a>
                        @role('beneficiario|admin|profesor')
                            @if ($a->student)
                                <span class="text-neutral-500">· {{ $a->student->name }}</span>
                                <a href="mailto:{{ $a->student->email }}"
                                    class="text-neutral-500 underline decoration-neutral-300 underline-offset-2 transition hover:text-amber-700">{{ $a->student->email }}</a>
                            @endif
                        @endrole
                        <span class="badge {{ $statusBadges[$a->status] ?? '' }}">{{ ['applied' => 'Postulado', 'accepted' => 'Aceptado', 'rejected' => 'Rechazado', 'in_progress' => 'En progreso', 'completed' => 'Completado', 'withdrawn' => 'Abandonado'][$a->status] ?? $a->status }}</span>
                    </span>
                    <span class="flex flex-wrap items-center gap-2">
                        @hasanyrole('profesor|admin')
                            @if ($a->status === 'applied')
                                @can('review', $a)
                                    <form method="POST" action="{{ route('assignments.status.update', $a) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="accepted">
                                        <button class="btn-primary px-3 py-1.5 text-xs">Aceptar</button>
                                    </form>
                                    <form method="POST" action="{{ route('assignments.status.update', $a) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="btn-danger px-3 py-1.5 text-xs">Rechazar</button>
                                    </form>
                                @endcan
                            @endif
                        @endhasanyrole
                        @can('complete', $a->projectIdea)
                            <a href="{{ route('ideas.show', $a->projectIdea) }}" class="btn-ghost px-3 py-1.5">Finalizar proyecto</a>
                        @endcan
                        @can('delete', $a)
                            <form method="POST" action="{{ route('assignments.destroy', $a) }}">@csrf @method('DELETE')<button class="text-rose-600 underline underline-offset-2 hover:text-rose-800">Eliminar</button></form>
                        @endcan
                        @can('withdraw', $a)
                            <form method="POST" action="{{ route('assignments.withdraw', $a) }}"
                                onsubmit="return confirm('¿Abandonar este proyecto? Se liberará tu cupo.');">
                                @csrf
                                @method('PATCH')
                                <button class="text-rose-600 underline underline-offset-2 hover:text-rose-800">Abandonar proyecto</button>
                            </form>
                        @endcan
                    </span>
                </div>

                @role('student')
                    @php
                        $beneficiary = $a->projectIdea?->organizer;
                    @endphp
                    @if ($beneficiary)
                        <p class="-mt-1 text-xs text-neutral-500">
                            Contacto del beneficiario:
                            <span class="text-neutral-700">{{ $beneficiary->name }}</span>
                            · <a href="mailto:{{ $beneficiary->email }}"
                                class="text-neutral-500 underline decoration-neutral-300 underline-offset-2 transition hover:text-amber-700">{{ $beneficiary->email }}</a>
                            @if ($beneficiary->institution_name && $beneficiary->institution_name !== $beneficiary->name)
                                · {{ $beneficiary->institution_name }}
                            @endif
                        </p>
                    @endif
                @endrole

                @role('student')
                    @if ($a->updates->isNotEmpty() || in_array($a->status, ['accepted', 'in_progress', 'completed'], true))
                        @php
                            $studentUpdates = $a->updates->sortByDesc('created_at');
                        @endphp

                        <div class="space-y-3 border-t border-neutral-200 pt-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="eyebrow">Seguimiento de entregas</p>
                                    <p class="text-xs text-neutral-500">Todos los avances que enviaste, con su estado actual.</p>
                                </div>
                                <span class="text-xs text-neutral-500">
                                    {{ $studentUpdates->count() }} {{ $studentUpdates->count() === 1 ? 'avance enviado' : 'avances enviados' }}
                                </span>
                            </div>

                            <x-project-progress
                                :updates="$studentUpdates"
                                title="Progreso de tus entregas"
                                subtitle="Según las etapas aprobadas por el profesor." />

                            <x-progress-table
                                :updates="$studentUpdates"
                                subtitle="Estado de cada avance que enviaste." />

                            @if ($studentUpdates->isNotEmpty())
                                <div class="space-y-2">
                                    @foreach ($studentUpdates as $update)
                                        <x-progress-card :update="$update" :show-student="false" />
                                    @endforeach
                                </div>
                            @else
                                <p class="rounded-xl border border-dashed border-neutral-200 px-3 py-4 text-center text-sm text-neutral-500">
                                    Todavía no enviaste avances.
                                </p>
                            @endif
                        </div>
                    @endif

                    @if ($a->canReceiveUpdates())
                        <div class="border-t border-neutral-200 pt-3">
                            <x-progress-form :assignment="$a" />
                        </div>
                    @elseif (in_array($a->status, ['applied', 'accepted', 'in_progress'], true))
                        <div class="flex flex-wrap items-center gap-3 border-t border-neutral-200 pt-3">
                            <button type="button" disabled
                                class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl border border-neutral-200 bg-neutral-100 px-4 py-2 text-sm font-medium text-neutral-500">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor" class="h-4 w-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                Agregar avance
                            </button>

                            <p class="text-xs text-neutral-500">
                                @if ($a->status === 'applied')
                                    Se habilita cuando el profesor apruebe tu postulación.
                                @else
                                    Se habilita cuando el profesor inicie el proyecto y quede en desarrollo.
                                @endif
                            </p>
                        </div>
                    @endif
                @endrole
            </div>
        @empty
            <div class="panel p-8 text-center text-sm text-neutral-500">{{ request()->filled('search') ? 'No se encontraron postulaciones con ese criterio.' : 'No hay postulaciones.' }}</div>
        @endforelse
        <div class="pt-1">{{ $assignments->links() }}</div>
    </div>
</x-app-layout>
