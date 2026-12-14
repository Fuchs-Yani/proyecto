<nav x-data="{ open: false }" class="sticky top-0 z-30 border-b border-neutral-200 bg-ink-950/80 backdrop-blur-xl">
    <div class="mx-auto max-w-6xl px-4">
        <div class="flex h-16 justify-between">
            <div class="flex items-center gap-6">
                <a href="/" class="flex items-center gap-2 font-bold tracking-tight text-neutral-900">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-accent to-aqua text-sm font-black text-neutral-900">I</span>
                    IDEATÓN
                </a>
                <div class="hidden gap-1 text-sm sm:flex">
                    @auth
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Panel</x-nav-link>
                    @endauth
                    <x-nav-link :href="route('ideas.index')" :active="request()->routeIs('ideas.index', 'ideas.show', 'ideas.create')">
                        {{ auth()->check() ? 'Ideas' : 'Proyectos' }}
                    </x-nav-link>
                    <x-nav-link :href="route('completed.index')" :active="request()->routeIs('completed.*')">
                        Proyectos terminados
                    </x-nav-link>
                    @auth
                        @role('beneficiario')
                        <x-nav-link :href="route('ideas.mine')" :active="request()->routeIs('ideas.mine')">Mis ideas</x-nav-link>
                        @endrole
                        @hasanyrole('profesor|admin')
                        <x-nav-link :href="route('professor.students')" :active="request()->routeIs('professor.students')">Alumnos</x-nav-link>
                        @endhasanyrole
                        @can('viewAny', App\Models\Assignment::class)
                        <x-nav-link :href="route('assignments.index')" :active="request()->routeIs('assignments.*')">Postulaciones</x-nav-link>
                        @endcan
                        @can('viewAny', App\Models\ProjectUpdate::class)
                        <x-nav-link :href="route('progress.index')" :active="request()->routeIs('progress.*')">Avances</x-nav-link>
                        @endcan
                    @endauth
                </div>
            </div>
            <div class="hidden items-center gap-3 sm:flex">
                <x-theme-toggle />
                @auth
                    <x-notification-bell class="p-2" />
                    <span class="badge badge-accent">{{ auth()->user()->roleLabel() }}</span>
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="flex items-center gap-2 rounded-lg border border-neutral-200 bg-neutral-100 px-2 py-1 text-sm text-neutral-500 transition hover:border-neutral-300 hover:text-neutral-900">
                                <x-avatar :user="Auth::user()" size="h-8 w-8" />
                                <span class="hidden md:inline">{{ Auth::user()->name }}</span>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">Editar perfil</x-dropdown-link>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Cerrar sesión</x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <a href="{{ route('login') }}" class="text-sm text-neutral-500 transition hover:text-neutral-900">Ingresar</a>
                    <a href="{{ route('register') }}" class="btn-primary py-2">Registrarse</a>
                @endauth
            </div>
            <div class="-me-2 flex items-center sm:hidden">
                <x-theme-toggle class="me-2" />
                <button @click="open = ! open" class="rounded-lg border border-neutral-200 p-2 text-neutral-700" aria-label="Abrir menú">☰</button>
            </div>
        </div>
    </div>
    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-neutral-200 px-4 py-3 text-sm sm:hidden">
        <div class="space-y-1">
            @auth
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Panel</x-responsive-nav-link>
            @endauth
            <x-responsive-nav-link :href="route('ideas.index')" :active="request()->routeIs('ideas.index', 'ideas.show', 'ideas.create')">
                {{ auth()->check() ? 'Ideas' : 'Proyectos' }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('completed.index')" :active="request()->routeIs('completed.*')">
                Proyectos terminados
            </x-responsive-nav-link>
            @auth
                <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                    Notificaciones
                    @if (auth()->user()->unreadNotifications()->count() > 0)
                        ({{ auth()->user()->unreadNotifications()->count() }})
                    @endif
                </x-responsive-nav-link>
                @role('beneficiario')
                <x-responsive-nav-link :href="route('ideas.mine')" :active="request()->routeIs('ideas.mine')">Mis ideas</x-responsive-nav-link>
                @endrole
                @hasanyrole('profesor|admin')
                <x-responsive-nav-link :href="route('professor.students')" :active="request()->routeIs('professor.students')">Alumnos</x-responsive-nav-link>
                @endhasanyrole
                @can('viewAny', App\Models\Assignment::class)
                <x-responsive-nav-link :href="route('assignments.index')" :active="request()->routeIs('assignments.*')">Postulaciones</x-responsive-nav-link>
                @endcan
                @can('viewAny', App\Models\ProjectUpdate::class)
                <x-responsive-nav-link :href="route('progress.index')" :active="request()->routeIs('progress.*')">Avances</x-responsive-nav-link>
                @endcan
            @else
                <x-responsive-nav-link :href="route('login')" :active="request()->routeIs('login')">Ingresar</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('register')" :active="request()->routeIs('register')">Registrarse</x-responsive-nav-link>
            @endauth
        </div>
    </div>
</nav>
