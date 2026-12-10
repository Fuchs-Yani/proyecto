@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-lg bg-white/10 px-3 py-2 text-start text-base font-semibold text-white transition duration-150 ease-in-out'
            : 'block w-full rounded-lg px-3 py-2 text-start text-base font-medium text-neutral-400 transition duration-150 ease-in-out hover:bg-white/5 hover:text-white';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
