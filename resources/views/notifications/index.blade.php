<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="eyebrow">Bandeja</span>
                <h2 class="heading mt-1">Notificaciones</h2>
                <p class="subheading">Novedades sobre tus postulaciones, ideas y avances.</p>
            </div>

            @if (auth()->user()->unreadNotifications()->count() > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn-ghost">
                        Marcar todas como leídas
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-3 px-4 py-6">
        <x-flash-toast />

        @forelse ($notifications as $notification)
            @php($data = $notification->data)
            <a href="{{ route('notifications.read', $notification->id) }}"
                class="block rounded-2xl border p-4 transition {{ $notification->read_at ? 'border-neutral-200 bg-ink-850 hover:border-neutral-300' : 'border-amber-300 bg-amber-50 hover:border-accent/45' }}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <p class="font-semibold text-neutral-900">{{ $data['title'] ?? 'Notificación' }}</p>
                        <p class="text-sm text-neutral-500">{{ $data['message'] ?? '' }}</p>
                    </div>
                    @if (! $notification->read_at)
                        <span class="badge badge-accent">
                            Nueva
                        </span>
                    @endif
                </div>
                <p class="mt-2 text-xs text-neutral-500">
                    {{ $notification->created_at?->diffForHumans() }}
                </p>
            </a>
        @empty
            <div class="panel px-4 py-10 text-center text-sm text-neutral-500">
                Todavía no tenés notificaciones.
            </div>
        @endforelse

        @if ($notifications->hasPages())
            <div class="pt-2">{{ $notifications->links() }}</div>
        @endif
    </div>
</x-app-layout>
