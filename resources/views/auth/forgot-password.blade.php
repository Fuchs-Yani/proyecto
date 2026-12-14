<x-guest-layout>
    <div class="text-center">
        <span class="eyebrow">IDEATÓN</span>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-neutral-900">Recuperar contraseña</h1>
        <p class="mt-2 text-sm text-neutral-500">
            Escribí tu correo y te enviaremos un enlace para elegir una nueva contraseña.
        </p>
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autofocus placeholder="tu@correo.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <button class="btn-primary w-full">
            {{ __('Enviar enlace de recuperación') }}
        </button>

        <p class="text-center text-sm text-neutral-500">
            <a href="{{ route('login') }}" class="text-neutral-500 underline underline-offset-2 hover:text-neutral-900">Volver a ingresar</a>
        </p>
    </form>
</x-guest-layout>
