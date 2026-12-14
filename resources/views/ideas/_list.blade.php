@php
    $showProgress = $showProgress ?? false;

    $activeApplicationIdeaId = null;

    if (auth()->check() && auth()->user()->hasRole('student')) {
        $activeApplicationIdeaId = auth()->user()->assignments()->active()->value('project_idea_id');
        $activeApplicationIdeaId = $activeApplicationIdeaId !== null
            ? (int) $activeApplicationIdeaId
            : null;
    }

    $statusLabels = ['available' => 'Disponible', 'in_development' => 'En desarrollo', 'completed' => 'Terminado', 'cancelled' => 'Cancelado'];
    $statusBadges = ['available' => 'badge-accent', 'in_development' => 'badge-aqua', 'completed' => 'badge', 'cancelled' => 'badge-coral'];
@endphp

<x-flash-toast />

@if ($errors->any())
    <div class="rounded-xl border border-rose-300 bg-rose-50 p-3 text-sm text-rose-600">{{ $errors->first() }}</div>
@endif

@forelse($ideas as $idea)
    <div class="panel space-y-3 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('ideas.show', $idea) }}" class="font-bold text-neutral-900 hover:text-amber-700">{{ $idea->title }}</a>
                    <span class="badge {{ $statusBadges[$idea->status] ?? '' }}">{{ $statusLabels[$idea->status] ?? $idea->status }}</span>
                </div>
                <p class="mt-1 text-sm text-neutral-500">
                    {{ $idea->organizer->name ?? '' }}
                    <span class="text-neutral-700">·</span> 📎 {{ $idea->attachments->count() }}
                    @if ($idea->max_students !== null)
                        <span class="text-neutral-700">·</span> 👥 {{ $idea->activeAssignmentsCount() }}/{{ $idea->max_students }} postulantes
                    @elseif ($idea->isPendingReview())
                        <span class="text-neutral-700">·</span> ⏳ Pendiente de revisión
                    @endif
                </p>
                @if ($idea->requirement)
                    @php
                        $requirementStatusLabel = match ($idea->requirement->status) {
                            \App\Models\ProjectRequirement::STATUS_DRAFT => 'borrador',
                            \App\Models\ProjectRequirement::STATUS_PENDING => 'pendientes de aprobación',
                            \App\Models\ProjectRequirement::STATUS_APPROVED => 'aprobados',
                            default => 'sin redactar',
                        };
                    @endphp
                    <p class="mt-1 text-xs text-neutral-500">
                        📝 Requerimientos: {{ $requirementStatusLabel }}
                        @if ($idea->requirementsApproved())
                            · ✓ {{ $idea->requirement->beneficiaryApprovalRequired() ? 'beneficiario y profesor' : 'profesor' }}
                        @elseif ($idea->requirement->hasBeneficiaryApproval())
                            · falta aprobación del profesor
                        @elseif ($idea->requirement->hasProfessorApproval())
                            · {{ $idea->requirement->beneficiaryApprovalRequired() ? 'falta aprobación del beneficiario' : 'aprobado por el profesor' }}
                        @endif
                    </p>
                @endif
                @if (auth()->check() && auth()->id() === $idea->organizer_id && $idea->unansweredQuestionsCount() > 0)
                    <p class="mt-1 text-xs font-semibold text-amber-700">
                        💬 {{ $idea->unansweredQuestionsCount() }} {{ $idea->unansweredQuestionsCount() === 1 ? 'consulta sin responder' : 'consultas sin responder' }}
                    </p>
                @endif
                @if ($idea->tags->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($idea->tags as $tag)
                            <a href="{{ route('ideas.index', ['tag' => $tag->id]) }}" class="badge hover:border-accent/40 hover:text-amber-700">#{{ $tag->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ideas.show', $idea) }}" class="btn-ghost px-3 py-1.5">Ver</a>

                @hasanyrole('profesor|admin')
                    @can('analyze', $idea)
                        <details class="relative">
                            <summary class="btn-ghost cursor-pointer list-none px-3 py-1.5">
                                {{ $idea->max_students === null ? 'Analizar' : 'Cambiar cupo' }}
                            </summary>
                            <div class="absolute right-0 z-20 mt-1 w-64 rounded-xl border border-neutral-200 bg-ink-800 p-3 shadow-xl shadow-neutral-900/10">
                                <form method="POST" action="{{ route('ideas.quota.update', $idea) }}" class="space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="max_students_{{ $idea->id }}" class="block text-[11px] font-semibold uppercase tracking-wide text-neutral-500">
                                        Cantidad de alumnos ({{ \App\Models\ProjectIdea::MIN_STUDENTS }} a {{ \App\Models\ProjectIdea::MAX_STUDENTS }})
                                    </label>
                                    <input id="max_students_{{ $idea->id }}" type="number" name="max_students"
                                        min="{{ \App\Models\ProjectIdea::MIN_STUDENTS }}" max="{{ \App\Models\ProjectIdea::MAX_STUDENTS }}"
                                        value="{{ $idea->max_students }}" required class="field">
                                    <p class="text-xs text-neutral-500">Postulantes actuales: {{ $idea->activeAssignmentsCount() }}</p>
                                    <button class="btn-primary w-full px-3 py-1.5 text-xs">Guardar cupo</button>
                                </form>
                            </div>
                        </details>
                    @endcan

                    @if ($idea->status === 'available' && $idea->acceptedAssignmentsCount() > 0)
                        @can('startDevelopment', $idea)
                            @include('ideas._start-development-form', ['idea' => $idea])
                        @endcan
                    @endif
                @endhasanyrole

                @role('student')
                    @if ($activeApplicationIdeaId === $idea->id)
                        <span class="badge badge-accent">Ya postulado</span>
                    @elseif (! $activeApplicationIdeaId && $idea->isOpenForApplications() && $idea->hasAvailableSlots())
                        @can('create', App\Models\Assignment::class)
                            <form method="POST" action="{{ route('assignments.store', $idea) }}">@csrf<button class="btn-primary px-3 py-1.5">Postularme</button></form>
                        @endcan
                    @endif
                @endrole
                @role('beneficiario')
                    @if($idea->organizer_id === auth()->id())<span class="badge">Mi idea</span>@endif
                @endrole
                @role('admin')
                    <a href="/admin/project-ideas/{{ $idea->id }}/edit" class="btn-ghost px-3 py-1.5">Admin</a>
                @endrole
            </div>
        </div>

        @if ($showProgress)
            <x-project-progress
                :updates="$idea->updates"
                title="Progreso del proyecto"
                subtitle="Según las etapas aprobadas por el profesor." />
        @endif
    </div>
@empty
    <div class="panel p-8 text-center text-sm text-neutral-500">{{ $emptyMessage ?? 'No hay ideas disponibles.' }}</div>
@endforelse

<div class="pt-1">{{ $ideas->links() }}</div>
