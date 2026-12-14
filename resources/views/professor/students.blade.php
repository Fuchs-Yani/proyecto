<x-app-layout>
    <x-slot name="header">
        <div>
            <span class="eyebrow">Comunidad</span>
            <h2 class="heading mt-1">Alumnos</h2>
            <p class="subheading">Estudiantes registrados en IDEATÓN.</p>
        </div>
    </x-slot>

    @php
        $yearLabels = ['2' => '2° año', '3' => '3° año'];
        $selectedYear = (string) request('year');
        $hasFilters = request()->filled('search') || array_key_exists($selectedYear, $yearLabels);
    @endphp

    <div class="mx-auto max-w-6xl px-4 py-6">
        <form method="GET" action="{{ route('professor.students') }}" class="mb-3 flex flex-wrap items-center gap-2">
            <input type="search" name="search" value="{{ request('search') }}" spellcheck="false"
                placeholder="Buscar por nombre o email…"
                class="field w-full sm:w-96" />
            <select name="year" class="field w-full sm:w-44" aria-label="Filtrar por año de carrera" onchange="this.form.submit()">
                <option value="">Todos los años</option>
                @foreach ($yearLabels as $value => $label)
                    <option value="{{ $value }}" @selected($selectedYear === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn-primary">Buscar</button>
            @if ($hasFilters)
                <a href="{{ route('professor.students') }}" class="btn-ghost">Limpiar</a>
            @endif
        </form>

        @if ($hasFilters)
            <p class="mb-3 text-sm text-neutral-500">
                @if (request()->filled('search'))
                    Resultados para «{{ request('search') }}»
                @else
                    Alumnos
                @endif
                @if (array_key_exists($selectedYear, $yearLabels))
                    · Año: {{ $yearLabels[$selectedYear] }}
                @endif
                : {{ $students->total() }}.
            </p>
        @endif

        <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-ink-850">
            <div class="overflow-x-auto">
                <table class="table-dark">
                    <thead>
                        <tr>
                            <th>Alumno</th>
                            <th>Email</th>
                            <th class="text-center">Año de carrera</th>
                            <th class="text-center">Postulaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td class="font-medium">
                                    <div class="flex items-center gap-2">
                                        <x-avatar :user="$student" size="h-7 w-7" />
                                        <span class="text-neutral-900">{{ $student->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $student->email }}</td>
                                <td class="text-center">
                                    {{ $student->career_year ? $student->career_year.'° año' : '—' }}
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-accent min-w-8 justify-center">{{ $student->assignments_count }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-neutral-500">{{ $hasFilters ? 'No se encontraron alumnos con ese criterio.' : 'Todavía no hay alumnos registrados.' }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">{{ $students->links() }}</div>
    </div>
</x-app-layout>
