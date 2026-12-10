<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IDEATÓN</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-ink-950 font-sans text-neutral-200 antialiased">
    {{-- NAV --}}
    <header class="sticky top-0 z-30 border-b border-white/5 bg-ink-950/80 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
            <a href="/" class="flex items-center gap-2 font-bold tracking-tight text-white">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-accent to-aqua text-sm font-black text-ink-950">I</span>
                IDEATÓN
            </a>
            <nav class="flex items-center gap-3 text-sm">
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn-primary py-2">Panel</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="text-neutral-400 transition hover:text-white">Ingresar</a>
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
            <h1 class="text-4xl font-black tracking-tight text-white sm:text-6xl">
                IDEATÓN
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-neutral-400">
                “Conectando necesidades reales con talento en formación”
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="#explorar" class="btn-primary px-6 py-3">Explorar proyectos</a>
                @guest
                    <a href="{{ route('register') }}" class="btn-ghost px-6 py-3">Sumarme</a>
                @endguest
            </div>

            {{-- STATS --}}
            <div class="mx-auto mt-12 grid max-w-3xl grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach([
                    ['+30', 'Proyectos desarrollados'],
                    ['+100', 'Estudiantes participantes'],
                    ['+15', 'Instituciones beneficiadas'],
                ] as [$value, $label])
                    <div class="panel px-5 py-4 text-left">
                        <p class="text-2xl font-black text-white">{{ $value }}</p>
                        <p class="mt-0.5 text-xs text-neutral-500">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 4 PILARES --}}
        <section class="mx-auto grid max-w-6xl grid-cols-1 gap-3 px-4 py-6 sm:grid-cols-2 md:grid-cols-4">
            @foreach([
                ['Desarrollo de software', 'Proyectos reales con alcance definido.', 'from-accent/20 to-transparent', 'text-accent'],
                ['Colaboración', 'Estudiantes y beneficiarios trabajando juntos.', 'from-aqua/20 to-transparent', 'text-aqua'],
                ['Seguimiento', 'Asignaciones con estados y avances.', 'from-violet/20 to-transparent', 'text-violet'],
                ['Documentación', 'Adjuntos y evidencias por proyecto.', 'from-coral/20 to-transparent', 'text-coral'],
            ] as [$t, $d, $gradient, $textColor])
                <div class="panel group p-5 transition hover:border-white/15">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br {{ $gradient }} {{ $textColor }}">
                        <span class="text-sm font-black">▪</span>
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-white">{{ $t }}</h3>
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
                    ['Beneficiarios', '🏢', 'Publican o proponen una necesidad tecnológica real.', 'accent'],
                    ['Alumnos', '🎓', 'Exploran la lista, eligen el proyecto que más les interese y se postulan.', 'aqua'],
                    ['Profesores', '📋', 'Guían la asignación, evalúan el desarrollo y aprueban los avances.', 'violet'],
                ] as [$title, $icon, $description, $tone])
                    <div class="panel p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-neutral-300">{{ $title }}</span>
                            <span class="text-2xl">{{ $icon }}</span>
                        </div>
                        <p class="mt-3 rounded-xl border border-white/5 bg-white/[0.02] p-3 text-sm text-neutral-400">{{ $description }}</p>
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
                <a href="{{ route('ideas.index') }}" class="text-sm text-neutral-400 underline underline-offset-2 hover:text-white">Ver todos →</a>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($finished ?? [] as $p)
                    <div class="panel flex flex-col overflow-hidden sm:flex-row">
                        <div class="flex-1 p-5">
                            <div class="text-base font-semibold text-white">{{ $p->title }}</div>
                            <div class="mt-1 text-sm text-neutral-500">{{ \Illuminate\Support\Str::limit($p->description, 90) }}</div>
                            <div class="mt-2 text-xs text-neutral-600">Por {{ $p->organizer->name ?? '' }} · Terminado</div>
                        </div>
                        <div class="flex w-full items-center justify-center bg-gradient-to-br from-accent/15 to-aqua/10 p-6 text-xs font-semibold text-accent sm:w-48">
                            Terminado ✓
                        </div>
                    </div>
                @empty
                    <p class="panel p-6 text-center text-sm text-neutral-500">
                        Aún no hay proyectos terminados.
                        <a href="{{ route('ideas.index') }}" class="text-accent underline underline-offset-2 hover:text-white">Ver proyectos</a>
                    </p>
                @endforelse
            </div>
        </section>
    </div>

    <footer class="border-t border-white/5 py-6 text-center text-xs text-neutral-600">
        Instituto Sedes Sapientiae 2026 · IDEATÓN
    </footer>
</body>
</html>
