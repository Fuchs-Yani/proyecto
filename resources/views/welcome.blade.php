<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IDEATÓN</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @include('layouts.partials.theme-init')
</head>
<body class="min-h-screen bg-ink-950 font-sans text-neutral-800 antialiased">
    {{-- NAV --}}
    <header class="sticky top-0 z-30 border-b border-neutral-200 bg-ink-950/80 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
            <a href="/" class="flex items-center gap-2 font-bold tracking-tight text-neutral-900">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-accent to-aqua text-sm font-black text-neutral-900">I</span>
                IDEATÓN
            </a>
            <nav class="flex items-center gap-3 text-sm">
                <x-theme-toggle />
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn-primary py-2">Panel</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="text-neutral-500 transition hover:text-neutral-900">Ingresar</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn-primary py-2">Registrarse</a>
                    @endif
                @endauth
            </nav>
        </div>
    </header>

    <div class="surface-grid">
        {{-- HERO --}}
        <section class="mx-auto max-w-6xl px-4 pb-10 pt-16 text-center sm:pt-24">
            <h1 class="text-4xl font-black tracking-tight text-neutral-900 sm:text-6xl">
                IDEATÓN
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-neutral-500">
                “Conectando necesidades reales con talento en formación”
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="#explorar" class="btn-primary px-6 py-3">Explorar proyectos</a>
                @guest
                    <a href="{{ route('register') }}" class="btn-ghost px-6 py-3">Sumarme</a>
                @endguest
            </div>

            {{-- STATS: valores reales calculados en HomeController --}}
            <div class="mx-auto mt-12 grid max-w-4xl grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach($stats ?? [] as $key => $stat)
                    <div class="panel px-5 py-4 text-left" data-stat="{{ $key }}">
                        <p class="text-2xl font-black text-neutral-900">{{ number_format($stat['value']) }}</p>
                        <p class="mt-0.5 text-xs text-neutral-500">{{ $stat['label'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 4 PILARES --}}
        <section class="mx-auto grid max-w-6xl grid-cols-1 gap-3 px-4 py-6 sm:grid-cols-2 md:grid-cols-4">
            @foreach([
                ['Desarrollo de software', 'Proyectos reales con alcance definido.', 'from-accent/20 to-transparent', 'text-amber-700', 'code'],
                ['Colaboración', 'Estudiantes y beneficiarios trabajando juntos.', 'from-aqua/20 to-transparent', 'text-cyan-700', 'team'],
                ['Seguimiento', 'Asignaciones con estados y avances.', 'from-violet/20 to-transparent', 'text-violet-600', 'progress'],
                ['Documentación', 'Adjuntos y evidencias por proyecto.', 'from-coral/20 to-transparent', 'text-rose-600', 'document'],
            ] as [$t, $d, $gradient, $textColor, $icon])
                <div class="panel group p-5 transition hover:border-neutral-300">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-neutral-200 bg-gradient-to-br {{ $gradient }} {{ $textColor }}">
                        @switch($icon)
                            @case('code')
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" />
                                </svg>
                                @break
                            @case('team')
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                </svg>
                                @break
                            @case('progress')
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                                </svg>
                                @break
                            @case('document')
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                @break
                        @endswitch
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-neutral-900">{{ $t }}</h3>
                    <p class="mt-1 text-xs text-neutral-500">{{ $d }}</p>
                </div>
            @endforeach
        </section>

        {{-- COMO FUNCIONA --}}
        <section class="mx-auto max-w-6xl px-4 py-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="eyebrow">Cómo funciona</span>
                    <h2 class="heading mt-1">Tres roles, un mismo objetivo</h2>
                </div>
            </div>
            <div class="mt-5 grid gap-3 md:grid-cols-3">
                @foreach([
                    ['Beneficiarios', 'building', 'Publican o proponen una necesidad tecnológica real.', 'from-accent/20 to-transparent', 'text-amber-700'],
                    ['Alumnos', 'student', 'Exploran la lista, eligen el proyecto que más les interese y se postulan.', 'from-aqua/20 to-transparent', 'text-cyan-700'],
                    ['Profesores', 'teacher', 'Guían la asignación, evalúan el desarrollo y aprueban los avances.', 'from-violet/20 to-transparent', 'text-violet-600'],
                ] as [$title, $icon, $description, $gradient, $textColor])
                    <div class="panel p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-neutral-700">{{ $title }}</span>
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-neutral-200 bg-gradient-to-br {{ $gradient }} {{ $textColor }}">
                                @switch($icon)
                                    @case('building')
                                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                                        </svg>
                                        @break
                                    @case('student')
                                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                                        </svg>
                                        @break
                                    @case('teacher')
                                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0 1 18 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3 1.5 1.5 3-3.75" />
                                        </svg>
                                        @break
                                @endswitch
                            </span>
                        </div>
                        <p class="mt-3 rounded-xl border border-neutral-200 bg-neutral-50 p-3 text-sm text-neutral-500">{{ $description }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- EXPLORAR PROYECTOS: terminados --}}
        <section id="explorar" class="mx-auto max-w-6xl scroll-mt-24 px-4 py-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="eyebrow">Galería</span>
                    <h2 class="heading mt-1">Proyectos terminados</h2>
                </div>
                <a href="{{ route('completed.index') }}" class="text-sm text-neutral-500 underline underline-offset-2 hover:text-neutral-900">Ver todos →</a>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($finished ?? [] as $p)
                    <a href="{{ route('completed.show', $p) }}"
                        class="panel flex flex-col overflow-hidden transition hover:border-accent/30 sm:flex-row">
                        <div class="flex-1 p-5">
                            <div class="text-base font-semibold text-neutral-900">{{ $p->title }}</div>
                            <div class="mt-1 text-sm text-neutral-500">{{ \Illuminate\Support\Str::limit($p->description, 90) }}</div>
                            <div class="mt-2 text-xs text-neutral-500">Por {{ $p->organizer->name ?? '' }} · Terminado</div>
                        </div>
                        <div class="flex w-full items-center justify-center bg-gradient-to-br from-accent/15 to-aqua/10 p-6 text-xs font-semibold text-amber-700 sm:w-48">
                            Ver entrega ✓
                        </div>
                    </a>
                @empty
                    <p class="panel p-6 text-center text-sm text-neutral-500">
                        Aún no hay proyectos terminados.
                        <a href="{{ route('ideas.index') }}" class="text-amber-700 underline underline-offset-2 hover:text-neutral-900">Ver proyectos</a>
                    </p>
                @endforelse
            </div>
        </section>
    </div>

    <footer class="border-t border-neutral-200 py-6 text-center text-xs text-neutral-500">
        Instituto Sedes Sapientiae 2026 · IDEATÓN
    </footer>
</body>
</html>
