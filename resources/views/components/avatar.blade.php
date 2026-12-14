@props(['user' => null, 'size' => 'h-9 w-9'])

@php
    $user = $user ?? auth()->user();
    $url = $user?->profilePhotoUrl();
    $initials = collect(explode(' ', trim((string) $user?->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

@if ($url)
    <img src="{{ $url }}" alt="Foto de perfil de {{ $user->name }}"
        {{ $attributes->merge(['class' => $size.' rounded-full border border-neutral-200 object-cover']) }}>
@else
    <span aria-hidden="true"
        {{ $attributes->merge(['class' => $size.' inline-flex shrink-0 items-center justify-center rounded-full border border-neutral-200 bg-neutral-100 text-xs font-semibold text-neutral-700']) }}>
        {{ $initials !== '' ? $initials : '?' }}
    </span>
@endif
