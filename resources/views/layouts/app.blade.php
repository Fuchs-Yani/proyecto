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
    <body @class(['surface-grid', 'min-h-screen bg-ink-950 font-sans text-neutral-800 antialiased', 'app-shell' => auth()->check()])>
        @if (auth()->check() && auth()->user()->hasRole('profesor'))
            <div x-data="{ open: false }" class="min-h-screen lg:flex">
                @include('layouts.professor-sidebar')

                <div class="flex min-w-0 flex-1 flex-col">
                    <div class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-neutral-200 bg-ink-950/90 px-4 backdrop-blur lg:hidden">
                        <a href="/" class="flex items-center gap-2 font-bold text-neutral-900">
                            <span class="h-2 w-2 rounded-full bg-accent glow-accent"></span>
                            IDEATÓN
                        </a>
                    <div class="flex items-center gap-2">
                        <x-theme-toggle />
                        <button type="button" @click="open = true" class="rounded-lg border border-neutral-200 p-2 text-neutral-700 transition hover:bg-neutral-100" aria-label="Abrir menú">☰</button>
                    </div>
                    </div>

                    @isset($header)
                        @unless (request()->routeIs('dashboard'))
                            <header class="border-b border-neutral-200 bg-ink-900/40">
                                <div class="mx-auto max-w-6xl px-4 py-5">
                                    {{ $header }}
                                </div>
                            </header>
                        @endunless
                    @endisset

                    <main class="flex-1">{{ $slot }}</main>

                    <footer class="mt-10 border-t border-neutral-200 py-5 text-center text-xs text-neutral-500">
                        Instituto Sedes Sapientiae 2026 · IDEATÓN
                    </footer>
                </div>
            </div>
        @else
            <div class="flex min-h-screen flex-col">
                @include('layouts.navigation')

                @isset($header)
                    <header class="border-b border-neutral-200 bg-ink-900/40">
                        <div class="mx-auto max-w-6xl px-4 py-5">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="flex-1">{{ $slot }}</main>

                <footer class="mt-10 border-t border-neutral-200 py-5 text-center text-xs text-neutral-500">
                    Instituto Sedes Sapientiae 2026 · IDEATÓN
                </footer>
            </div>
        @endif

        <script>
            // Evita que un aviso viejo reaparezca al volver atrás (restauración desde caché del navegador).
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    document.querySelectorAll('[data-flash-toast]').forEach(function (toast) {
                        toast.remove();
                    });
                }
            });
        </script>
    </body>
</html>
