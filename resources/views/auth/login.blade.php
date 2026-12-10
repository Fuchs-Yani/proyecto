<x-guest-layout>
    <div class="text-center">
        <span class="eyebrow">IDEATÓN</span>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-white">Ingresar</h1>
        <p class="mt-1 text-sm text-neutral-500">Conectá necesidades reales con talento en formación.</p>
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="tu@correo.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input id="password" class="mt-1" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-white/15 bg-ink-900 text-accent focus:ring-accent/40" name="remember">
                <span class="text-sm text-neutral-400">{{ __('Recordarme') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm text-neutral-500 transition hover:text-accent" href="{{ route('password.request') }}">{{ __('¿Olvidaste tu contraseña?') }}</a>
            @endif
        </div>

        <button class="btn-primary w-full">{{ __('Ingresar') }}</button>

        <p class="pt-2 text-center text-sm text-neutral-500">
            ¿No tenés cuenta?
            <a href="{{ route('register') }}" class="font-semibold text-accent hover:text-white">Registrate</a>
            <span class="text-neutral-700">·</span>
            <a href="{{ route('ideas.index') }}" class="text-neutral-400 underline underline-offset-2 hover:text-white">Explorar proyectos</a>
        </p>
    </form>
</x-guest-layout>
