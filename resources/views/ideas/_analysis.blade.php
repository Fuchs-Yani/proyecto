@php
    $user = auth()->user();
    $isOwner = $user !== null && $projectIdea->organizer_id === $user->id;
    $isStaff = $user?->hasAnyRole(['admin', 'profesor']) ?? false;
    $isTeamMember = $user?->hasRole('student') && $projectIdea->isTeamMember($user);

    $questions = $projectIdea->questions->sortBy('created_at');
    $answeredQuestions = $questions->filter(fn ($question) => $question->isAnswered());
    $requirement = $projectIdea->requirement;
    $beneficiaryApprovalRequired = $requirement?->beneficiaryApprovalRequired() ?? ! ($projectIdea->organizer?->hasRole('profesor') ?? false);

    $requirementLabel = match ($requirement?->status) {
        \App\Models\ProjectRequirement::STATUS_DRAFT => 'Borrador',
        \App\Models\ProjectRequirement::STATUS_PENDING => 'Pendiente de aprobación',
        \App\Models\ProjectRequirement::STATUS_APPROVED => 'Aprobada',
        default => 'Sin redactar',
    };

    $requirementBadge = match ($requirement?->status) {
        \App\Models\ProjectRequirement::STATUS_DRAFT => 'badge-amber',
        \App\Models\ProjectRequirement::STATUS_PENDING => 'badge-aqua',
        \App\Models\ProjectRequirement::STATUS_APPROVED => 'badge-accent',
        default => '',
    };
@endphp

<section id="analisis" class="panel space-y-5 p-5">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h3 class="text-sm font-bold text-neutral-900">Análisis y requerimientos</h3>
            <p class="mt-1 max-w-2xl text-xs text-neutral-500">
                El equipo aceptado consulta sobre el sistema, redacta los requerimientos y los envía.
                {{ $beneficiaryApprovalRequired ? 'El beneficiario y el profesor deben aprobarlos antes de iniciar.' : 'Como esta idea fue publicada por un profesor, basta su aprobación para iniciar.' }}
            </p>
        </div>
        <span class="badge {{ $requirementBadge }}">
            {{ $requirementLabel }}
        </span>
    </div>

    <div class="grid gap-2 text-xs sm:grid-cols-2 lg:grid-cols-4">
        <div class="panel-muted p-3">
            <p class="font-semibold text-neutral-800">1. Preguntas</p>
            <p class="mt-0.5 text-neutral-500">{{ $answeredQuestions->count() }} de {{ $questions->count() }} consultas respondidas</p>
        </div>
        <div class="panel-muted p-3">
            <p class="font-semibold text-neutral-800">2. Requerimientos</p>
            <p class="mt-0.5 text-neutral-500">{{ $requirement ? $requirementLabel : 'Sin redactar' }}</p>
        </div>
        <div class="panel-muted p-3">
            <p class="font-semibold text-neutral-800">3. Aprobaciones</p>
            <p class="mt-0.5 text-neutral-500">
                @if ($beneficiaryApprovalRequired)
                    {{ $requirement?->hasBeneficiaryApproval() ? 'Beneficiario ✓' : 'Beneficiario pendiente' }} ·
                @else
                    Beneficiario: no corresponde ·
                @endif
                {{ $requirement?->hasProfessorApproval() ? 'Profesor ✓' : 'Profesor pendiente' }}
            </p>
        </div>
        <div class="panel-muted p-3">
            <p class="font-semibold text-neutral-800">4. Inicio</p>
            <p class="mt-0.5 text-neutral-500">
                {{ $projectIdea->requirementsApproved()
                    ? ($projectIdea->status === 'available' ? 'Habilitado para iniciar' : 'Proyecto iniciado')
                    : 'Bloqueado hasta aprobar' }}
            </p>
        </div>
    </div>

    {{-- Preguntas del equipo --}}
    <div class="space-y-3 border-t border-neutral-200 pt-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-semibold text-neutral-900">Preguntas al beneficiario</h4>
                <p class="mt-0.5 max-w-2xl text-xs text-neutral-500">
                    Solo los alumnos aceptados en el equipo pueden preguntar. Podés escribir varias preguntas
                    en un mismo mensaje y el beneficiario las responde todas juntas.
                </p>
            </div>
            <span class="text-xs text-neutral-500">{{ $questions->count() }} {{ $questions->count() === 1 ? 'consulta' : 'consultas' }}</span>
        </div>

        @forelse ($questions as $question)
            <article class="space-y-2 rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-neutral-500">
                    <span>
                        <span class="font-semibold text-neutral-800">{{ $question->asker->name ?? 'Alumno del equipo' }}</span>
                        · {{ $question->created_at?->format('d/m/Y H:i') }}
                    </span>
                    @if ($question->isAnswered())
                        <span class="badge badge-accent">Respondida</span>
                    @else
                        <span class="badge badge-amber">Pendiente de respuesta</span>
                    @endif
                </div>

                <p class="whitespace-pre-line text-sm text-neutral-800">{{ $question->question }}</p>

                @if ($question->isAnswered())
                    <div class="rounded-lg border border-amber-300 bg-amber-50 p-3">
                        <p class="text-xs font-semibold text-amber-700">
                            Respuesta de {{ $question->answerer->name ?? 'el beneficiario' }}
                            @if ($question->answered_at) · {{ $question->answered_at->format('d/m/Y H:i') }} @endif
                        </p>
                        <p class="mt-1 whitespace-pre-line text-sm text-neutral-700">{{ $question->answer }}</p>
                    </div>
                @else
                    @can('answerQuestion', $projectIdea)
                        <form method="POST" action="{{ route('questions.answer', $question) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <label for="answer_{{ $question->id }}" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-neutral-500">
                                Respuesta del beneficiario
                            </label>
                            <textarea id="answer_{{ $question->id }}" name="answer" rows="4" required maxlength="8000"
                                placeholder="Respondé las preguntas en el mismo orden…" class="field">{{ old('answer') }}</textarea>
                            <button class="btn-primary px-3 py-1.5 text-xs">Enviar respuesta</button>
                        </form>
                    @endcan
                @endif

                @can('deleteQuestion', [$projectIdea, $question])
                    @if (! $question->isAnswered())
                        <form method="POST" action="{{ route('questions.destroy', $question) }}">
                            @csrf
                            @method('DELETE')
                            <button class="text-xs text-rose-600 underline underline-offset-2 hover:text-rose-800">Eliminar consulta</button>
                        </form>
                    @endif
                @endcan
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-neutral-200 px-3 py-4 text-center text-sm text-neutral-500">
                Todavía no hay preguntas para el beneficiario.
            </p>
        @endforelse

        @can('askQuestion', $projectIdea)
            <form method="POST" action="{{ route('ideas.questions.store', $projectIdea) }}" class="space-y-2 rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                @csrf
                <label for="question" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-neutral-500">Nuevas preguntas para el beneficiario</label>
                <textarea id="question" name="question" rows="5" required maxlength="5000"
                    placeholder="Podés escribir varias preguntas en un solo texto. Por ejemplo:&#10;1. ¿Qué datos debe mostrar la ficha de cada animal?&#10;2. ¿Quién actualiza el estado cuando un animal es adoptado?&#10;3. ¿Qué información necesita el formulario de adopción?"
                    class="field">{{ old('question') }}</textarea>
                <p class="text-xs text-neutral-500">Escribí todas las preguntas que necesites en un mismo mensaje, preferentemente numeradas.</p>
                @error('question')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                <button class="btn-primary px-3 py-1.5 text-xs">Enviar preguntas</button>
            </form>
        @endcan
    </div>

    {{-- Lista de requerimientos --}}
    <div class="space-y-3 border-t border-neutral-200 pt-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-semibold text-neutral-900">Lista de requerimientos del sistema</h4>
                <p class="mt-0.5 max-w-2xl text-xs text-neutral-500">
                    La redacta el equipo aceptado a partir de las respuestas. Debe aprobarla el beneficiario y el profesor.
                </p>
            </div>
            @if ($requirement)
                <span class="text-xs text-neutral-500">
                    Enviada {{ $requirement->submitted_at?->format('d/m/Y H:i') ?? 'sin enviar' }}
                </span>
            @endif
        </div>

        @if ($requirement && in_array($requirement->status, [\App\Models\ProjectRequirement::STATUS_PENDING, \App\Models\ProjectRequirement::STATUS_APPROVED], true))
            <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                <p class="whitespace-pre-line text-sm text-neutral-800">{{ $requirement->content }}</p>
            </div>
        @endif

        @can('manageRequirements', $projectIdea)
            @if (! $requirement || $requirement->isDraft())
                <form method="POST" action="{{ route('ideas.requirements.save', $projectIdea) }}" class="space-y-2">
                    @csrf
                    @method('PATCH')
                    <textarea name="content" rows="8" required maxlength="20000"
                        placeholder="Ej. 1. Registrar animales con ficha y foto. 2. Recibir solicitudes de adopción…"
                        class="field">{{ old('content', $requirement->content ?? '') }}</textarea>
                    @error('content')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap items-center gap-2">
                        <button class="btn-primary px-3 py-1.5 text-xs">
                            {{ $requirement ? 'Guardar borrador' : 'Crear borrador' }}
                        </button>
                    </div>
                </form>

                @if ($requirement && filled($requirement->content))
                    <form method="POST" action="{{ route('ideas.requirements.submit', $projectIdea) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn-primary px-3 py-1.5 text-xs">Enviar a aprobación</button>
                    </form>
                @endif
            @endif
        @endcan

        @if ($requirement)
            <div class="grid gap-2 sm:grid-cols-2">
                <div class="rounded-xl border p-3 text-xs {{ ! $beneficiaryApprovalRequired ? 'border-neutral-200 bg-neutral-50' : ($requirement->hasBeneficiaryApproval() ? 'border-amber-300 bg-amber-50' : 'border-neutral-200 bg-neutral-50') }}">
                    <p class="font-semibold text-neutral-800">Aprobación del beneficiario</p>
                    @if (! $beneficiaryApprovalRequired)
                        <p class="mt-1 text-neutral-500">No corresponde para una idea publicada por un profesor.</p>
                    @elseif ($requirement->hasBeneficiaryApproval())
                        <p class="mt-1 text-amber-700">
                            Aprobada por {{ $requirement->beneficiaryApprover->name ?? 'el beneficiario' }}
                            · {{ $requirement->beneficiary_approved_at?->format('d/m/Y H:i') }}
                        </p>
                    @else
                        <p class="mt-1 text-neutral-500">Pendiente.</p>
                    @endif
                </div>
                <div class="rounded-xl border p-3 text-xs {{ $requirement->hasProfessorApproval() ? 'border-amber-300 bg-amber-50' : 'border-neutral-200 bg-neutral-50' }}">
                    <p class="font-semibold text-neutral-800">Aprobación del profesor</p>
                    @if ($requirement->hasProfessorApproval())
                        <p class="mt-1 text-amber-700">
                            Aprobada por {{ $requirement->professorApprover->name ?? 'el profesor' }}
                            · {{ $requirement->professor_approved_at?->format('d/m/Y H:i') }}
                        </p>
                    @else
                        <p class="mt-1 text-neutral-500">Pendiente.</p>
                    @endif
                </div>
            </div>

            @can('approveRequirements', $projectIdea)
                @php
                    $approvalLabel = $isOwner ? 'Aprobar como beneficiario' : 'Aprobar como profesor';
                @endphp
                <form method="POST" action="{{ route('ideas.requirements.approve', $projectIdea) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn-primary px-3 py-1.5 text-xs">
                        {{ $approvalLabel }}
                    </button>
                </form>
            @endcan

            @if ($requirement->isApproved())
                <p class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    {{ $beneficiaryApprovalRequired ? 'Requerimientos aprobados por el beneficiario y el profesor.' : 'Requerimientos aprobados por el profesor.' }}
                    @if ($projectIdea->status === 'available')
                        El profesor ya puede iniciar el proyecto.
                    @endif
                </p>
            @endif
        @endif
    </div>
</section>
