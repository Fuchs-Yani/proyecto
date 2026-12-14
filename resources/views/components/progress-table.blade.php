@props([
    'updates' => [],
    'title' => 'Historial de avances',
    'subtitle' => null,
])

@php
    $updates = collect($updates)->sortByDesc('created_at');

    $statusLabels = [
        \App\Models\ProjectUpdate::STATUS_APPROVED => 'Aprobado',
        \App\Models\ProjectUpdate::STATUS_REJECTED => 'Rechazado',
        \App\Models\ProjectUpdate::STATUS_PENDING => 'Pendiente de revisión',
    ];

    $statusClasses = [
        \App\Models\ProjectUpdate::STATUS_APPROVED => 'badge-accent',
        \App\Models\ProjectUpdate::STATUS_REJECTED => 'badge-coral',
        \App\Models\ProjectUpdate::STATUS_PENDING => 'badge-amber',
    ];
@endphp

@if ($updates->isNotEmpty())
    <div class="space-y-2">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h4 class="text-sm font-bold text-neutral-900">{{ $title }}</h4>
                @if ($subtitle)
                    <p class="text-xs text-neutral-500">{{ $subtitle }}</p>
                @endif
            </div>
            <span class="text-xs text-neutral-500">
                {{ $updates->count() }} {{ $updates->count() === 1 ? 'registro' : 'registros' }}
            </span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-neutral-200">
            <table class="table-dark">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Etapa</th>
                        <th>Avance</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($updates as $update)
                        <tr class="align-top">
                            <td class="whitespace-nowrap">
                                {{ $update->created_at?->format('d/m/Y') }}
                            </td>
                            <td class="whitespace-nowrap font-medium text-neutral-800">
                                {{ $update->stageLabel() }}
                            </td>
                            <td>
                                <a href="#avance-{{ $update->id }}" class="text-neutral-700 hover:text-neutral-900 hover:underline">
                                    {{ \Illuminate\Support\Str::limit($update->description, 100) }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge {{ $statusClasses[$update->status] ?? '' }}">
                                    {{ $statusLabels[$update->status] ?? $update->status }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
