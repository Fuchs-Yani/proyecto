<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>IDEATÓN</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('layouts.partials.theme-init')
    </head>
    <body class="min-h-screen bg-ink-950 font-sans text-neutral-800 antialiased">
        <div class="surface-grid min-h-screen">
            <header class="border-b border-neutral-200">
                <div class="mx-auto flex max-w-md items-center justify-between px-4 py-4">
                    <a href="/" class="flex items-center gap-2 font-bold text-neutral-900">
                        <span class="h-2 w-2 rounded-full bg-accent glow-accent"></span>
                        IDEATÓN
                    </a>
                    <div class="flex items-center gap-2">
                        <x-theme-toggle />
                        <a href="/" class="text-sm text-neutral-500 transition hover:text-neutral-900">Volver al inicio</a>
                    </div>
                </div>
            </header>

            <div class="flex flex-col items-center px-4 pt-10 pb-12">
                <div class="w-full rounded-2xl border border-neutral-200 bg-ink-850/90 p-6 shadow-2xl shadow-neutral-900/10 backdrop-blur sm:max-w-md">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-xs text-neutral-500">Instituto Sedes Sapientiae 2026</p>
            </div>
        </div>
    </body>
</html>
