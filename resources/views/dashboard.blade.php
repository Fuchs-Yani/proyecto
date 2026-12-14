<x-app-layout>
    @unless (auth()->user()->hasRole('beneficiario'))
        <x-slot name="header">
            @if (auth()->user()->hasAnyRole(['student', 'profesor']))
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <span class="eyebrow">IDEATÓN</span>
                        <h2 class="heading mt-1">Panel</h2>
                    </div>
                    <span class="badge">{{ auth()->user()->roleLabel() }}</span>
                </div>
            @else
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <span class="eyebrow">IDEATÓN</span>
                        <h2 class="heading mt-1">Panel · {{ auth()->user()->roleLabel() }}</h2>
                    </div>
                </div>
            @endif
        </x-slot>
    @endunless

    <div class="mx-auto max-w-6xl space-y-4 px-4 py-6">
        @if (auth()->user()->hasRole('student'))
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="eyebrow">Explorar</span>
                    <h3 class="heading mt-1">Ideas publicadas</h3>
                    <p class="subheading">Explorá las ideas disponibles y postulate a la que te interese.</p>
                </div>
            </div>

            @include('ideas._list', ['ideas' => $ideas])
        @elseif (auth()->user()->hasRole('profesor'))
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="eyebrow">Resumen</span>
                    <h2 class="heading mt-1">Hola, {{ auth()->user()->name }}</h2>
                    <p class="subheading">Este es el resumen de tus ideas y proyectos.</p>
                </div>
                <span class="badge badge-accent">Docente</span>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <section class="panel p-5 lg:col-span-2">
                    <div class="mb-4">
                        <h3 class="font-bold text-neutral-900">Estado de los proyectos</h3>
                        <p class="text-sm text-neutral-500">Distribución global según la etapa de cada proyecto.</p>
                    </div>
                    <x-project-status-chart :segments="$projectStatuses" />
                </section>

                <section class="panel p-5">
                    <h3 class="font-bold text-neutral-900">Acciones pendientes</h3>
                    <p class="text-sm text-neutral-500">Lo que requiere tu revisión ahora.</p>

                    <div class="mt-4 space-y-3">
                        <a href="{{ route('assignments.index', ['status' => 'applied']) }}"
                            class="block rounded-xl border border-neutral-200 bg-neutral-50 p-4 transition hover:border-accent/30 hover:bg-neutral-100">
                            <p class="text-sm text-neutral-500">Postulaciones por evaluar</p>
                            <p class="mt-1 text-3xl font-black text-neutral-900">{{ $pendingApplicationsCount }}</p>
                        </a>
                        <a href="{{ route('progress.index') }}"
                            class="block rounded-xl border border-neutral-200 bg-neutral-50 p-4 transition hover:border-accent/30 hover:bg-neutral-100">
                            <p class="text-sm text-neutral-500">Avances pendientes</p>
                            <p class="mt-1 text-3xl font-black text-neutral-900">{{ $pendingUpdatesCount }}</p>
                        </a>
                    </div>
                </section>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('professor.students') }}" class="panel p-4 transition hover:border-neutral-300">
                    <p class="text-xs uppercase tracking-wide text-neutral-500">Alumnos</p>
                    <p class="mt-1 text-2xl font-black text-neutral-900">{{ $stats['students'] }}</p>
                </a>
                @can('viewAny', App\Models\Assignment::class)
                <a href="{{ route('assignments.index') }}" class="panel p-4 transition hover:border-neutral-300">
                    <p class="text-xs uppercase tracking-wide text-neutral-500">Postulaciones</p>
                    <p class="mt-1 text-2xl font-black text-neutral-900">{{ $stats['applications'] }}</p>
                </a>
                @endcan
                <a href="{{ route('ideas.index') }}" class="panel p-4 transition hover:border-neutral-300">
                    <p class="text-xs uppercase tracking-wide text-neutral-500">Proyectos</p>
                    <p class="mt-1 text-2xl font-black text-neutral-900">{{ $stats['ideas'] }}</p>
                </a>
                <a href="{{ route('ideas.index') }}" class="panel p-4 transition hover:border-neutral-300">
                    <p class="text-xs uppercase tracking-wide text-neutral-500">Ideas disponibles</p>
                    <p class="mt-1 text-2xl font-black text-neutral-900">{{ $stats['available'] }}</p>
                </a>
            </div>

            <section class="panel p-5">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-neutral-900">Estado de los alumnos</h3>
                        <p class="text-sm text-neutral-500">
                            Cuántos alumnos se postularon y en qué situación está su postulación.
                        </p>
                    </div>
                    <span class="badge">
                        {{ $studentSummary['applied'] }} de {{ $studentSummary['total'] }} alumnos ya se postularon
                    </span>
                </div>

                <x-project-status-chart :segments="$studentStatuses" center-label="alumnos" />
            </section>

            <section class="panel overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 px-5 py-4">
                    <div>
                        <h3 class="font-bold text-neutral-900">Postulaciones por evaluar</h3>
                        <p class="text-sm text-neutral-500">Solicitudes de alumnos que todavía esperan tu decisión.</p>
                    </div>
                    @can('viewAny', App\Models\Assignment::class)
                    <a href="{{ route('assignments.index', ['status' => 'applied']) }}" class="text-sm text-amber-700 underline underline-offset-2 hover:text-neutral-900">Ver todas</a>
                    @endcan
                </div>

                <div class="overflow-x-auto">
                    <table class="table-dark">
                        <thead>
                            <tr>
                                <th>Alumno</th>
                                <th>Proyecto</th>
                                <th>Fecha de postulación</th>
                                <th class="text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendingApplications as $application)
                                <tr>
                                    <td class="font-medium">{{ $application->student->name ?? '—' }}</td>
                                    <td>
                                        @if ($application->projectIdea)
                                            <a href="{{ route('ideas.show', $application->projectIdea) }}" class="hover:text-neutral-900 hover:underline">{{ $application->projectIdea->title }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $application->applied_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="text-right">
                                        <a href="{{ route('assignments.index', ['status' => 'applied']) }}#postulacion-{{ $application->id }}"
                                            class="btn-primary px-3 py-1.5 text-xs">
                                            Evaluar
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-neutral-500">No hay postulaciones pendientes de evaluación.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 px-5 py-4">
                    <div>
                        <h3 class="font-bold text-neutral-900">Avances enviados</h3>
                        <p class="text-sm text-neutral-500">Últimas entregas que esperan revisión.</p>
                    </div>
                    @can('viewAny', App\Models\ProjectUpdate::class)
                    <a href="{{ route('progress.index') }}" class="text-sm text-amber-700 underline underline-offset-2 hover:text-neutral-900">Ver todos</a>
                    @endcan
                </div>

                <div class="overflow-x-auto">
                    <table class="table-dark">
                        <thead>
                            <tr>
                                <th>Alumno</th>
                                <th>Proyecto</th>
                                <th>Fecha de envío</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendingUpdates as $update)
                                <tr>
                                    <td class="font-medium">{{ $update->student->name ?? '—' }}</td>
                                    <td>
                                        @if ($update->projectIdea)
                                            <a href="{{ route('ideas.show', $update->projectIdea) }}" class="hover:text-neutral-900 hover:underline">{{ $update->projectIdea->title }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $update->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td>
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <a href="{{ route('progress.index') }}#avance-{{ $update->id }}"
                                                class="btn-ghost px-3 py-1.5 text-xs">
                                                Revisar
                                            </a>
                                            @can('approve', $update)
                                                <form method="POST" action="{{ route('progress.approve', $update) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn-primary px-3 py-1.5 text-xs">Aprobar</button>
                                                </form>
                                            @endcan
                                            @can('reject', $update)
                                                <form method="POST" action="{{ route('progress.reject', $update) }}"
                                                    onsubmit="return confirm('¿Rechazar este avance? El alumno podrá enviar uno nuevo.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn-danger px-3 py-1.5 text-xs">Rechazar</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-neutral-500">No hay avances pendientes de revisión.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @elseif (auth()->user()->hasRole('beneficiario'))
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="eyebrow">Resumen</span>
                    <h2 class="heading mt-1">Hola, {{ auth()->user()->name }}</h2>
                    <p class="subheading">Este es el resumen de tus ideas y proyectos.</p>
                </div>
                <a href="{{ route('ideas.mine') }}" class="btn-ghost">
                    Ver mis ideas
                </a>
            </div>

            <section class="panel overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 px-5 py-4">
                    <div>
                        <h3 class="font-bold text-neutral-900">Avances</h3>
                        <p class="text-sm text-neutral-500">Últimos avances aprobados de tus proyectos.</p>
                    </div>
                    <span class="badge badge-accent">
                        {{ $beneficiaryUpdatesCount }} {{ $beneficiaryUpdatesCount === 1 ? 'avance aprobado' : 'avances aprobados' }}
                    </span>
                </div>

                @if ($beneficiaryUpdates->isNotEmpty())
                    <div class="grid grid-cols-1 gap-4 p-5 lg:grid-cols-2">
                        @foreach ($beneficiaryUpdates as $update)
                            <div class="space-y-2">
                                @if ($update->projectIdea)
                                    <a href="{{ route('ideas.show', $update->projectIdea) }}"
                                        class="inline-flex text-sm font-semibold text-amber-700 hover:text-neutral-900 hover:underline">
                                        {{ $update->projectIdea->title }}
                                    </a>
                                @endif

                                <x-progress-card :update="$update" :show-repository="false" />
                            </div>
                        @endforeach
                    </div>

                    @if ($beneficiaryUpdatesCount > $beneficiaryUpdates->count())
                        <p class="border-t border-neutral-200 px-5 py-3 text-xs text-neutral-500">
                            Mostrando los últimos {{ $beneficiaryUpdates->count() }} de {{ $beneficiaryUpdatesCount }} avances aprobados.
                        </p>
                    @endif
                @else
                    <div class="px-5 py-10 text-center text-sm text-neutral-500">
                        Todavía no hay avances aprobados en tus proyectos.
                    </div>
                @endif
            </section>
        @elseif (auth()->user()->hasRole('admin'))
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="eyebrow">Administración</span>
                    <h2 class="heading mt-1">Centro de control</h2>
                    <p class="subheading">Gestioná ideas, postulaciones y usuarios de IDEATÓN.</p>
                </div>
                <span class="badge badge-aqua">Administrador</span>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('ideas.index') }}" class="panel group p-5 transition hover:border-accent/30">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700">💡</div>
                    <div class="mt-3 font-bold text-neutral-900">Ideas</div>
                    <div class="mt-1 text-sm text-neutral-500">Listá y revisá el detalle de las ideas y proyectos.</div>
                </a>
                @can('viewAny', App\Models\Assignment::class)
                <a href="{{ route('assignments.index') }}" class="panel group p-5 transition hover:border-aqua/30">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700">📄</div>
                    <div class="mt-3 font-bold text-neutral-900">Postulaciones</div>
                    <div class="mt-1 text-sm text-neutral-500">Todas las postulaciones del sistema.</div>
                </a>
                @endcan
                <a href="{{ route('profile.edit') }}" class="panel group p-5 transition hover:border-violet/30">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-600">👤</div>
                    <div class="mt-3 font-bold text-neutral-900">Editar perfil</div>
                    <div class="mt-1 text-sm text-neutral-500">Actualizá tus datos y tu contraseña.</div>
                </a>
                <a href="/admin" class="panel group p-5 transition hover:border-rose-300">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600">⚙️</div>
                    <div class="mt-3 font-bold text-neutral-900">Administración</div>
                    <div class="mt-1 text-sm text-neutral-500">Accedé al panel de administración.</div>
                </a>
            </div>

            <div class="panel p-5 text-sm">
                <p class="font-semibold text-neutral-900">Qué ve cada rol</p>
                <ul class="mt-3 space-y-2 text-neutral-500">
                    <li class="flex gap-2"><span class="text-amber-700">▪</span><span><b class="text-neutral-800">Estudiante:</b> ideas disponibles, postularse/retirar/abandonar proyectos, descargar adjuntos.</span></li>
                    <li class="flex gap-2"><span class="text-cyan-700">▪</span><span><b class="text-neutral-800">Beneficiario:</b> ideas, postulaciones de sus ideas, subir/borrar adjuntos propios.</span></li>
                    <li class="flex gap-2"><span class="text-violet-600">▪</span><span><b class="text-neutral-800">Profesor:</b> ideas, adjuntos y seguimiento de postulaciones.</span></li>
                    <li class="flex gap-2"><span class="text-rose-600">▪</span><span><b class="text-neutral-800">Administrador:</b> todo + panel de administración.</span></li>
                </ul>
            </div>
        @endif
    </div>
</x-app-layout>
