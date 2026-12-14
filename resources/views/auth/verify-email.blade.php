<x-guest-layout>
    <div class="text-center">
        <span class="eyebrow">IDEATÓN</span>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-neutral-900">Verificá tu correo</h1>
        <p class="mt-2 text-sm text-neutral-500">
            Antes de empezar, verificá tu correo haciendo clic en el enlace que te enviamos.
            Si no lo recibiste, podemos enviarte otro.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-700">
            {{ __('Enviamos un nuevo enlace de verificación a tu correo.') }}
        </div>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="btn-primary">
                {{ __('Reenviar verificación') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-neutral-500 underline underline-offset-2 transition hover:text-neutral-900">
                {{ __('Cerrar sesión') }}
            </button>
        </form>
    </div>
</x-guest-layout>
