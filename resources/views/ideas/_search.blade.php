@php
    $searchTerm = trim((string) request('search'));
    $searchTag = $searchTerm === ''
        ? null
        : ($tags ?? collect())->first(fn ($tag) => mb_strtolower($tag->name) === mb_strtolower($searchTerm));

    $isStaff = auth()->check() && auth()->user()->hasAnyRole(['profesor', 'admin']);

    $statusOptions = [
        'available' => 'Disponible',
        'in_development' => 'En desarrollo',
        'completed' => 'Terminado',
        'cancelled' => 'Cancelado',
    ];

    $selectedStatus = (string) request('status');
    $selectedYear = (string) request('year');

    $hasFilters = request()->filled('search')
        || request()->filled('tag')
        || ($isStaff && (request()->filled('status') || request()->filled('year')));
@endphp

<form method="GET" action="{{ $action }}" class="flex flex-wrap items-center gap-2">
    <input type="search" name="search" value="{{ request('search') }}"
        placeholder="Buscar por nombre, beneficiario o etiqueta…"
        spellcheck="false"
        class="field w-full sm:w-96" />

    <select name="tag" class="field w-full sm:w-52" onchange="this.form.submit()">
        <option value="">Todas las etiquetas</option>
        @foreach (($tags ?? collect()) as $tag)
            <option value="{{ $tag->id }}" @selected((string) request('tag') === (string) $tag->id)>{{ $tag->name }}</option>
        @endforeach
    </select>

    @if ($isStaff)
        <select name="status" class="field w-full sm:w-52" aria-label="Filtrar por estado del proyecto" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="year" class="field w-full sm:w-44" aria-label="Filtrar por año de publicación" onchange="this.form.submit()">
            <option value="">Todos los años</option>
            @foreach (($years ?? collect()) as $year)
                <option value="{{ $year }}" @selected($selectedYear === (string) $year)>{{ $year }}</option>
            @endforeach
        </select>
    @endif

    <button class="btn-primary">Buscar</button>
    @if ($hasFilters)
        <a href="{{ $action }}" class="btn-ghost">Limpiar</a>
    @endif
</form>

@if ($hasFilters)
    <p class="text-sm text-neutral-500">
        @if ($searchTag)
            Ideas con la etiqueta «{{ $searchTag->name }}»
        @elseif (request()->filled('search'))
            Resultados para «{{ request('search') }}»
        @else
            Resultados
        @endif
        @if (request()->filled('tag'))
            con la etiqueta «{{ optional(($tags ?? collect())->firstWhere('id', (int) request('tag')))->name ?? request('tag') }}»
        @endif
        @if ($isStaff && request()->filled('status'))
            · Estado: {{ $statusOptions[$selectedStatus] ?? $selectedStatus }}
        @endif
        @if ($isStaff && request()->filled('year'))
            · Año: {{ $selectedYear }}
        @endif
        : {{ $ideas->total() }}.
    </p>
@endif
