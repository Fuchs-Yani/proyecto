<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <span class="eyebrow">Proyecto</span>
                <h2 class="heading mt-1">{{ $projectIdea->title }}</h2>
                <p class="subheading">
                    Estado: {{ ['available' => 'Disponible', 'in_development' => 'En desarrollo', 'completed' => 'Terminado', 'cancelled' => 'Cancelado'][$projectIdea->status] ?? $projectIdea->status }}
                    · Beneficiario: {{ $projectIdea->organizer->name ?? '' }}
                </p>
                @if ($projectIdea->max_students !== null)
                    <p class="subheading">
                        Cupo de postulantes: {{ $projectIdea->activeAssignmentsCount() }} / {{ $projectIdea->max_students }}
                        @if (! $projectIdea->hasAvailableSlots()) · Cupo completo @endif
                    </p>
                @elseif ($projectIdea->isPendingReview())
                    <p class="subheading">⏳ Pendiente de revisión del profesor.</p>
                @endif
            </div>
            <span class="badge {{ ['available' => 'badge-accent', 'in_development' => 'badge-aqua', 'completed' => 'badge', 'cancelled' => 'badge-coral'][$projectIdea->status] ?? '' }}">
                {{ ['available' => 'Disponible', 'in_development' => 'En desarrollo', 'completed' => 'Terminado', 'cancelled' => 'Cancelado'][$projectIdea->status] ?? $projectIdea->status }}
            </span>
        </div>
    </x-slot>
    <div class="mx-auto max-w-6xl space-y-4 px-4 py-6">
        <x-flash-toast />
        @if ($errors->any())
            <div class="rounded-xl border border-rose-300 bg-rose-50 p-3 text-sm text-rose-600">{{ $errors->first() }}</div>
        @endif

        <div class="panel p-5">
            <p class="whitespace-pre-line text-sm text-neutral-700">{{ $projectIdea->description }}</p>
        </div>

        @if ($projectIdea->status === 'cancelled' && $projectIdea->cancellation_reason)
            <div class="space-y-1 rounded-xl border border-rose-300 bg-rose-50 p-4">
                <p class="text-sm text-neutral-700"><span class="font-semibold text-rose-600">Motivo de cancelación:</span> {{ $projectIdea->cancellation_reason }}</p>
                @if ($projectIdea->cancelled_at)
                    <p class="text-xs text-neutral-500">Cancelada el {{ $projectIdea->cancelled_at->format('d/m/Y H:i') }}</p>
                @endif
            </div>
        @endif

        @php
            $viewer = auth()->user();
            $canReviewUpdates = $viewer?->hasAnyRole(['admin', 'profesor']) ?? false;
            $isBeneficiaryOwner = $viewer !== null && $projectIdea->organizer_id === $viewer->id;
            $isTeamMember = $viewer?->hasRole('student') && $projectIdea->isTeamMember($viewer);
            $projectUpdates = $projectIdea->updates;
            $approvedProjectUpdates = $projectUpdates
                ->where('status', \App\Models\ProjectUpdate::STATUS_APPROVED)
                ->sortBy('approved_at');
            $visibleUpdates = ($canReviewUpdates
                ? $projectUpdates
                : $approvedProjectUpdates)
                ->sortByDesc('created_at');
        @endphp

        @if ($isTeamMember || $isBeneficiaryOwner || $canReviewUpdates)
            @include('ideas._analysis')
        @endif

        @if ($canReviewUpdates || $isBeneficiaryOwner)
            <x-project-progress
                :updates="$canReviewUpdates ? $projectUpdates : $approvedProjectUpdates"
                title="Progreso del proyecto"
                subtitle="Basado en las etapas aprobadas por el profesor." />

            <section class="panel space-y-3 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-neutral-900">Avances del proyecto</h3>
                        <p class="text-xs text-neutral-500">
                            {{ $canReviewUpdates
                                ? 'Todos los avances enviados por los alumnos.'
                                : 'Solo se muestran las descripciones e imágenes aprobadas por el profesor.' }}
                        </p>
                    </div>
                    <span class="text-xs text-neutral-500">
                        {{ $visibleUpdates->count() }} {{ $visibleUpdates->count() === 1 ? 'avance' : 'avances' }}
                    </span>
                </div>

                @if ($visibleUpdates->isNotEmpty())
                    <x-progress-table
                        :updates="$visibleUpdates"
                        :subtitle="$canReviewUpdates
                            ? 'Todos los avances enviados por los alumnos.'
                            : 'Solo avances aprobados por el profesor.'" />

                    <div class="space-y-3">
                        @foreach ($visibleUpdates as $update)
                            <x-progress-card
                                :update="$update"
                                :show-student="$canReviewUpdates"
                                :show-repository="$canReviewUpdates"
                                :show-approve="$canReviewUpdates" />
                        @endforeach
                    </div>
                @else
                    <p class="py-4 text-center text-sm text-neutral-500">
                        Todavía no hay avances aprobados por el profesor.
                    </p>
                @endif
            </section>
        @endif

        @can('updateRepository', $projectIdea)
            <section class="panel space-y-3 p-5">
                <div>
                    <h3 class="text-sm font-bold text-neutral-900">Repositorio del proyecto</h3>
                    <p class="text-xs text-neutral-500">
                        Cargá el enlace del repositorio desde el inicio. Es obligatorio para cerrar la entrega.
                    </p>
                </div>

                <form method="POST" action="{{ route('ideas.repository.update', $projectIdea) }}"
                    class="flex flex-wrap items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="url" name="repository_url" required spellcheck="false"
                        value="{{ old('repository_url', $projectIdea->repository_url) }}"
                        placeholder="https://github.com/usuario/proyecto"
                        class="field w-full sm:w-96">
                    <button class="btn-primary">Guardar repositorio</button>
                    @if ($projectIdea->repository_url)
                        <a href="{{ $projectIdea->repository_url }}" target="_blank" rel="noopener"
                            class="btn-ghost">Abrir repositorio ↗</a>
                    @endif
                </form>
                @error('repository_url')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
            </section>
        @endcan

        @can('complete', $projectIdea)
            @php
                $checklist = $projectIdea->completionChecklist();
                $pendingCount = collect($checklist)
                    ->where('required', true)
                    ->where('completed', false)
                    ->count();
            @endphp

            <section class="space-y-3 rounded-2xl border border-amber-300 bg-amber-50 p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-neutral-900">Cerrar proyecto</h3>
                        <p class="text-xs text-neutral-500">
                            Al finalizar, el proyecto pasa a <b class="text-amber-700">Terminado</b> y se publica en la galería.
                            Solo se habilita cuando se cumplen todos los requisitos.
                        </p>
                    </div>
                    <span class="badge {{ $pendingCount === 0 ? 'badge-accent' : 'badge-amber' }}">
                        {{ $pendingCount === 0 ? 'Listo para finalizar' : $pendingCount.' pendiente(s)' }}
                    </span>
                </div>

                <ul class="grid gap-2 sm:grid-cols-2">
                    @foreach ($checklist as $item)
                        <li class="flex items-start gap-2 rounded-xl border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm {{ $item['completed'] ? 'text-neutral-700' : ($item['required'] ? 'text-neutral-500' : 'text-neutral-500') }}">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $item['completed'] ? 'bg-accent text-neutral-900' : ($item['required'] ? 'bg-neutral-200 text-neutral-500' : 'bg-neutral-100 text-neutral-500') }}">
                                {{ $item['completed'] ? '✓' : ($item['required'] ? '!' : '–') }}
                            </span>
                            <span>
                                <span class="flex flex-wrap items-center gap-2 font-medium">
                                    {{ $item['label'] }}
                                    <span class="badge {{ $item['required'] ? 'badge-amber' : '' }}">
                                        {{ $item['required'] ? 'Obligatorio' : 'Opcional' }}
                                    </span>
                                </span>
                                @unless ($item['completed'])
                                    <span class="block text-xs">
                                        {{ $item['required'] ? $item['hint'] : 'No es obligatorio; podés cargarlo si está disponible.' }}
                                    </span>
                                @endunless
                            </span>
                        </li>
                    @endforeach
                </ul>

                <form method="POST" action="{{ route('ideas.complete', $projectIdea) }}"
                    enctype="multipart/form-data" class="space-y-3 border-t border-neutral-200 pt-3"
                    onsubmit="return confirm('¿Finalizar el proyecto? Esta acción no se puede deshacer.');">
                    @csrf

                    <div class="grid gap-3 md:grid-cols-2">
                        <div class="space-y-1" x-data="{ fileName: 'Ningún archivo seleccionado' }">
                            <label for="requirements_pdf" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-neutral-500">
                                Requerimientos (PDF)
                            </label>
                            <input id="requirements_pdf" type="file" name="requirements_pdf" accept="application/pdf"
                                class="peer sr-only"
                                x-on:change="fileName = $event.target.files.length ? $event.target.files[0].name : 'Ningún archivo seleccionado'">
                            <div class="flex flex-wrap items-center gap-3">
                                <label for="requirements_pdf" class="inline-flex cursor-pointer items-center rounded-xl border border-neutral-200 bg-neutral-100 px-4 py-2 text-sm font-medium text-neutral-800 transition hover:border-neutral-300 hover:bg-neutral-200 peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">
                                    Seleccionar PDF
                                </label>
                                <span class="text-sm text-neutral-500" x-text="fileName">Ningún archivo seleccionado</span>
                            </div>
                            <p class="text-xs text-neutral-500">
                                @if ($projectIdea->requirements_pdf_path)
                                    Ya hay un documento cargado. Subí uno nuevo solo si querés reemplazarlo.
                                @else
                                    Adjuntá el documento final de requerimientos.
                                @endif
                            </p>
                            @error('requirements_pdf')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-1" x-data="{ fileName: 'Ningún archivo seleccionado' }">
                            <label for="tests_pdf" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-neutral-500">
                                Pruebas (PDF)
                            </label>
                            <input id="tests_pdf" type="file" name="tests_pdf" accept="application/pdf"
                                class="peer sr-only"
                                x-on:change="fileName = $event.target.files.length ? $event.target.files[0].name : 'Ningún archivo seleccionado'">
                            <div class="flex flex-wrap items-center gap-3">
                                <label for="tests_pdf" class="inline-flex cursor-pointer items-center rounded-xl border border-neutral-200 bg-neutral-100 px-4 py-2 text-sm font-medium text-neutral-800 transition hover:border-neutral-300 hover:bg-neutral-200 peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">
                                    Seleccionar PDF
                                </label>
                                <span class="text-sm text-neutral-500" x-text="fileName">Ningún archivo seleccionado</span>
                            </div>
                            <p class="text-xs text-neutral-500">
                                @if ($projectIdea->tests_pdf_path)
                                    Ya hay un documento cargado. Subí uno nuevo solo si querés reemplazarlo.
                                @else
                                    Adjuntá el informe de pruebas realizadas.
                                @endif
                            </p>
                            @error('tests_pdf')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-1 md:col-span-2" x-data="{ fileName: 'Ningún archivo seleccionado' }">
                            <label for="final_image" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-neutral-500">
                                Imagen del sistema terminado
                            </label>
                            <input id="final_image" type="file" name="final_image" accept="image/*"
                                class="peer sr-only"
                                x-on:change="fileName = $event.target.files.length ? $event.target.files[0].name : 'Ningún archivo seleccionado'">
                            <div class="flex flex-wrap items-center gap-3">
                                <label for="final_image" class="inline-flex cursor-pointer items-center rounded-xl border border-neutral-200 bg-neutral-100 px-4 py-2 text-sm font-medium text-neutral-800 transition hover:border-neutral-300 hover:bg-neutral-200 peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">
                                    Seleccionar imagen
                                </label>
                                <span class="text-sm text-neutral-500" x-text="fileName">Ningún archivo seleccionado</span>
                            </div>
                            <p class="text-xs text-neutral-500">
                                @if ($projectIdea->final_image_path)
                                    Ya hay una imagen cargada. Subí una nueva solo si querés reemplazarla.
                                @else
                                    JPG, PNG o WEBP · máx. 5 MB.
                                @endif
                            </p>
                            @error('final_image')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    @error('completion')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror

                    <button class="btn-primary">
                        Finalizar proyecto
                    </button>
                    @if ($pendingCount > 0)
                        <p class="text-xs text-neutral-500">
                            Los requisitos marcados con «!» deben completarse antes de finalizar. Si estás subiendo los archivos ahora, se validan al enviar el formulario.
                        </p>
                    @endif
                </form>
            </section>
        @endcan

        @can('update', $projectIdea)
            @php
                $openPanel = match (session('status')) {
                    'Descripción actualizada.' => 'descripcion',
                    'Etiquetas actualizadas.' => 'etiquetas',
                    'Archivo subido.', 'Archivo eliminado.' => 'adjuntos',
                    default => $errors->has('file') ? 'adjuntos' : null,
                };
            @endphp
            <div x-data="{ menu: false, panel: @js($openPanel) }" class="space-y-3">
                <div class="relative inline-block">
                    <button type="button" @click="menu = !menu" class="btn-ghost">
                        Editar idea <span class="text-[10px]">▼</span>
                    </button>
                    <div x-show="menu" x-cloak @click.outside="menu = false"
                        class="absolute z-20 mt-1 w-64 overflow-hidden rounded-xl border border-neutral-200 bg-ink-800 py-1 shadow-xl shadow-neutral-900/10">
                        <button type="button" @click="panel = 'descripcion'; menu = false"
                            class="block w-full px-3 py-2 text-left text-sm text-neutral-700 transition hover:bg-neutral-100 hover:text-neutral-900">Descripción de la idea</button>
                        <button type="button" @click="panel = 'adjuntos'; menu = false"
                            class="block w-full px-3 py-2 text-left text-sm text-neutral-700 transition hover:bg-neutral-100 hover:text-neutral-900">Adjuntos ({{ $projectIdea->attachments->count() }}/{{ \App\Models\ProjectIdea::MAX_ATTACHMENTS }})</button>
                        <button type="button" @click="panel = 'etiquetas'; menu = false"
                            class="block w-full px-3 py-2 text-left text-sm text-neutral-700 transition hover:bg-neutral-100 hover:text-neutral-900">Etiquetas</button>
                    </div>
                </div>

                <div x-show="panel === 'descripcion'" x-cloak class="panel space-y-3 p-5">
                    <h3 class="text-sm font-bold text-neutral-900">Descripción de la idea</h3>
                    <form method="POST" action="{{ route('ideas.update', $projectIdea) }}" class="space-y-2">
                        @csrf
                        @method('PATCH')
                        <textarea name="description" rows="6" required spellcheck="false" class="field">{{ old('description', $projectIdea->description) }}</textarea>
                        @error('description')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                        <div class="flex items-center gap-2">
                            <button class="btn-primary">Guardar descripción</button>
                            <button type="button" @click="panel = null" class="btn-ghost">Cancelar</button>
                        </div>
                    </form>
                </div>

                <div x-show="panel === 'adjuntos'" x-cloak class="panel p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-neutral-900">Adjuntos ({{ $projectIdea->attachments->count() }}/{{ \App\Models\ProjectIdea::MAX_ATTACHMENTS }})</h3>
                        <button type="button" @click="panel = null" class="text-sm text-neutral-500 underline hover:text-neutral-900">Cerrar</button>
                    </div>
                    @forelse($projectIdea->attachments as $a)
                        <div class="flex items-center justify-between gap-3 border-b border-neutral-200 py-2 text-sm">
                            <div class="flex min-w-0 items-center gap-3">
                                @if (in_array(strtolower($a->file_type), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true))
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($a->file_path) }}"
                                        alt="{{ $a->file_name }}"
                                        class="h-14 w-14 rounded-lg border border-neutral-200 object-cover">
                                @else
                                    <span class="flex h-14 w-14 items-center justify-center rounded-lg border border-neutral-200 bg-neutral-100 text-xs font-semibold text-neutral-500">{{ strtoupper($a->file_type ?: 'ARCHIVO') }}</span>
                                @endif
                                <span class="truncate text-neutral-700">{{ $a->file_name }} ({{ strtoupper($a->file_type) }})</span>
                            </div>
                            <span class="flex shrink-0 gap-3">
                                @can('view', $a)<a href="{{ route('attachments.download', $a) }}" class="text-amber-700 underline underline-offset-2 hover:text-neutral-900">Descargar</a>@endcan
                                @can('delete', $a)
                                    <form method="POST" action="{{ route('attachments.destroy', $a) }}">@csrf @method('DELETE')<button class="text-rose-600 hover:text-rose-800">Eliminar</button></form>
                                @endcan
                            </span>
                        </div>
                    @empty
                        <p class="py-2 text-sm text-neutral-500">Sin archivos.</p>
                    @endforelse
                    @if ($projectIdea->hasReachedAttachmentLimit())
                        <p class="mt-3 text-xs text-neutral-500">Alcanzaste el máximo de {{ \App\Models\ProjectIdea::MAX_ATTACHMENTS }} archivos por idea. Eliminá uno para poder subir otro.</p>
                    @else
                        @can('create', App\Models\Attachment::class)
                            <form method="POST" action="{{ route('attachments.store', $projectIdea) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">@csrf
                                <input id="attachment_file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif" class="peer sr-only" required>
                                <label for="attachment_file" class="btn-ghost cursor-pointer">
                                    Elegir archivo
                                </label>
                                <span id="attachment_file_name" class="text-sm text-neutral-500">Ningún archivo seleccionado</span>
                                <button class="btn-primary">Subir archivo</button>
                            </form>
                            <p class="mt-1 text-xs text-neutral-500">PDF o imágenes (JPG, PNG, WEBP, GIF) · máx. 10 MB · hasta {{ \App\Models\ProjectIdea::MAX_ATTACHMENTS }} archivos por idea</p>
                        @endcan
                    @endif
                </div>

                <div x-show="panel === 'etiquetas'" x-cloak class="panel space-y-3 p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-neutral-900">Etiquetas</h3>
                        <button type="button" @click="panel = null" class="text-sm text-neutral-500 underline hover:text-neutral-900">Cerrar</button>
                    </div>
                    @if ($projectIdea->tags->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($projectIdea->tags as $tag)
                                <a href="{{ route('ideas.index', ['tag' => $tag->id]) }}" class="badge hover:border-accent/40 hover:text-amber-700">#{{ $tag->name }}</a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-neutral-500">Esta idea todavía no tiene etiquetas.</p>
                    @endif

                    <form method="POST" action="{{ route('ideas.tags.update', $projectIdea) }}" class="flex flex-wrap items-center gap-2 pt-1">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="tags" value="{{ $projectIdea->tags->pluck('name')->implode(', ') }}"
                            placeholder="Ej. educación, gestión, web" spellcheck="false"
                            class="field sm:w-80" />
                        <button class="btn-primary">Guardar etiquetas</button>
                    </form>
                    <p class="text-xs text-neutral-500">Creá hasta {{ \App\Models\ProjectIdea::MAX_TAGS }} etiquetas para tu idea. Separá las etiquetas con comas.</p>
                    @error('tags')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        @endcan

        @cannot('update', $projectIdea)
            @if ($projectIdea->tags->isNotEmpty())
                <div class="panel p-4">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($projectIdea->tags as $tag)
                            <a href="{{ route('ideas.index', ['tag' => $tag->id]) }}" class="badge hover:border-accent/40 hover:text-amber-700">#{{ $tag->name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="panel p-5">
                <h3 class="text-sm font-bold text-neutral-900">Adjuntos ({{ $projectIdea->attachments->count() }}/{{ \App\Models\ProjectIdea::MAX_ATTACHMENTS }})</h3>
                @forelse($projectIdea->attachments as $a)
                    <div class="flex items-center justify-between gap-3 border-b border-neutral-200 py-2 text-sm">
                        <div class="flex min-w-0 items-center gap-3">
                            @if (in_array(strtolower($a->file_type), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true))
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($a->file_path) }}"
                                    alt="{{ $a->file_name }}"
                                    class="h-14 w-14 rounded-lg border border-neutral-200 object-cover">
                            @else
                                <span class="flex h-14 w-14 items-center justify-center rounded-lg border border-neutral-200 bg-neutral-100 text-xs font-semibold text-neutral-500">{{ strtoupper($a->file_type ?: 'ARCHIVO') }}</span>
                            @endif
                            <span class="truncate text-neutral-700">{{ $a->file_name }} ({{ strtoupper($a->file_type) }})</span>
                        </div>
                        <span class="flex shrink-0 gap-3">
                            @can('view', $a)<a href="{{ route('attachments.download', $a) }}" class="text-amber-700 underline underline-offset-2 hover:text-neutral-900">Descargar</a>@endcan
                        </span>
                    </div>
                @empty
                    <p class="py-2 text-sm text-neutral-500">Sin archivos.</p>
                @endforelse
            </div>
        @endcannot

        @can('delete', $projectIdea)
            <form method="POST" action="{{ route('ideas.destroy', $projectIdea) }}"
                onsubmit="return confirm('¿Eliminar esta idea? Solo se puede eliminar mientras no tenga postulaciones.');">
                @csrf
                @method('DELETE')
                <button class="btn-danger">Eliminar idea</button>
            </form>
        @elsecan('cancel', $projectIdea)
            <div class="space-y-2 rounded-xl border border-amber-300 bg-amber-50 p-5">
                <h3 class="text-sm font-bold text-amber-700">Cancelar idea</h3>
                <p class="text-sm text-neutral-500">
                    Esta idea ya tiene postulaciones o trabajo asociado, por lo que no se puede eliminar.
                    Si necesitás detenerla, cancelala indicando un motivo. Se conservarán las postulaciones y los avances.
                </p>
                <form method="POST" action="{{ route('ideas.cancel', $projectIdea) }}" class="space-y-2"
                    onsubmit="return confirm('¿Cancelar esta idea? Las postulaciones pendientes serán rechazadas.');">
                    @csrf
                    @method('PATCH')
                    <label for="cancellation_reason" class="block text-[11px] font-semibold uppercase tracking-[0.14em] text-neutral-500">Motivo de la cancelación</label>
                    <textarea id="cancellation_reason" name="cancellation_reason" rows="3" required maxlength="1000" class="field">{{ old('cancellation_reason') }}</textarea>
                    @error('cancellation_reason')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    <button class="btn-ghost border-amber-300 text-amber-700 hover:bg-amber-400/10">Cancelar idea</button>
                </form>
            </div>
        @endcan

        @role('student')
            @if ($alreadyApplied)
                @php
                    $mine = $projectIdea->assignments->firstWhere('student_id', auth()->id());
                @endphp
                <div class="panel space-y-3 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm text-neutral-700">
                            Ya postulado.
                            @if ($mine)
                                · {{ ['applied' => 'Postulado', 'accepted' => 'Aceptado', 'rejected' => 'Rechazado', 'in_progress' => 'En progreso', 'completed' => 'Completado', 'withdrawn' => 'Abandonado'][$mine->status] ?? $mine->status }}
                            @endif
                        </p>
                        @if ($mine)
                            @can('delete', $mine)
                                <form method="POST" action="{{ route('assignments.destroy', $mine) }}">@csrf @method('DELETE')<button class="btn-ghost px-3 py-1.5 text-rose-600">Retirar postulación</button></form>
                            @endcan
                            @can('withdraw', $mine)
                                <form method="POST" action="{{ route('assignments.withdraw', $mine) }}"
                                    onsubmit="return confirm('¿Abandonar este proyecto? Se liberará tu cupo.');">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn-danger px-3 py-1.5">Abandonar proyecto</button>
                                </form>
                            @endcan
                        @endif
                    </div>

                    @if ($mine)
                        @php
                            $studentUpdates = $mine->updates->sortByDesc('created_at');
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

                        @if ($mine->canReceiveUpdates())
                            <div class="border-t border-neutral-200 pt-3">
                                <x-progress-form :assignment="$mine" />
                            </div>
                        @elseif (in_array($mine->status, ['accepted', 'in_progress'], true))
                            <p class="border-t border-neutral-200 pt-3 text-xs text-neutral-500">
                                Los avances se habilitan cuando el proyecto está en desarrollo.
                            </p>
                        @elseif ($mine->status === 'applied')
                            <p class="border-t border-neutral-200 pt-3 text-xs text-neutral-500">
                                Podrás subir avances cuando el profesor acepte tu postulación.
                            </p>
                        @endif
                    @endif
                </div>
            @elseif ($activeAssignment)
                <p class="panel p-4 text-sm text-neutral-700">
                    Ya estás postulado a
                    <a href="{{ route('ideas.show', $activeAssignment->projectIdea) }}" class="font-semibold text-amber-700 underline underline-offset-2 hover:text-neutral-900">
                        {{ $activeAssignment->projectIdea?->title ?? 'otra idea' }}
                    </a>.
                    Solo podés postularte a una idea, pero podés seguir viendo las demás.
                </p>
            @elseif ($projectIdea->isPendingReview())
                <p class="panel p-4 text-sm text-neutral-700">El profesor todavía no definió el cupo para esta idea.</p>
            @elseif (! $projectIdea->isOpenForApplications())
                <p class="panel p-4 text-sm text-neutral-700">Esta idea ya no acepta postulaciones.</p>
            @elseif (! $projectIdea->hasAvailableSlots())
                <p class="panel p-4 text-sm text-neutral-700">Esta idea ya alcanzó el cupo máximo de postulantes.</p>
            @else
                @can('create', App\Models\Assignment::class)
                    <form method="POST" action="{{ route('assignments.store', $projectIdea) }}">@csrf<button class="btn-primary">Postularme</button></form>
                @endcan
            @endif
        @endrole

        @if (auth()->check() && (auth()->user()->hasAnyRole(['admin', 'profesor']) || $projectIdea->organizer_id === auth()->id()))
            <div class="panel p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-neutral-900">
                        Postulaciones ({{ $projectIdea->assignments->count() }})
                        · Aceptados: {{ $projectIdea->acceptedAssignmentsCount() }}
                    </h3>
                    @hasanyrole('profesor|admin')
                        @if ($projectIdea->status === 'available' && $projectIdea->acceptedAssignmentsCount() > 0)
                            @can('startDevelopment', $projectIdea)
                                @include('ideas._start-development-form', ['idea' => $projectIdea])
                            @endcan
                        @endif
                    @endhasanyrole
                </div>
                @forelse($projectIdea->assignments as $a)
                    <div class="flex justify-between border-b border-neutral-200 py-2 text-sm text-neutral-500">
                        <span>
                            <span class="font-medium text-neutral-800">{{ $a->student->name ?? '' }}</span>
                            @if ($a->student?->email) · {{ $a->student->email }} @endif
                            · {{ ['applied' => 'Postulado', 'accepted' => 'Aceptado', 'rejected' => 'Rechazado', 'in_progress' => 'En progreso', 'completed' => 'Completado', 'withdrawn' => 'Abandonado'][$a->status] ?? $a->status }}
                            · {{ $a->applied_at?->format('d/m/Y') }}
                        </span>
                    </div>
                @empty
                    <p class="py-2 text-sm text-neutral-500">Sin postulaciones.</p>
                @endforelse
            </div>
        @endif
    </div>

    <script>
        document.getElementById('attachment_file')?.addEventListener('change', function () {
            const output = document.getElementById('attachment_file_name');

            if (! output) {
                return;
            }

            output.textContent = this.files.length ? this.files[0].name : 'Ningún archivo seleccionado';
        });
    </script>
</x-app-layout>
