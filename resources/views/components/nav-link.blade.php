@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center rounded-lg bg-neutral-200 px-3 py-2 text-sm font-semibold leading-5 text-neutral-900 transition duration-150 ease-in-out'
            : 'inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium leading-5 text-neutral-500 transition duration-150 ease-in-out hover:bg-neutral-100 hover:text-neutral-900';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
