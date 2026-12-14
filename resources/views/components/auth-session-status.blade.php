@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-sm font-medium text-amber-700']) }}>
        {{ $status }}
    </div>
@endif
