<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-white">Requisitos de Entrega</h1>
            <p class="mt-1 text-sm text-neutral-400">Elegí qué condiciones serán obligatorias para finalizar cualquier proyecto.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-toast />

        <form method="POST" action="{{ route('professor.delivery-settings.update') }}" class="space-y-6">
            @csrf
            @method('PATCH')

            <div class="overflow-hidden rounded-2xl border border-white/10 bg-ink-900/70">
                @foreach ($requirements as $key => $requirement)
                    <label for="requirement-{{ $key }}" class="flex cursor-pointer items-center justify-between gap-6 border-b border-white/5 p-5 last:border-b-0 hover:bg-white/[0.03]">
                        <span>
                            <span class="block font-semibold text-white">{{ $requirement['label'] }}</span>
                            <span class="mt-1 block text-sm text-neutral-400">{{ $requirement['hint'] }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-3">
                            <span class="text-xs font-medium text-neutral-400">Obligatorio</span>
                            <input id="requirement-{{ $key }}" name="{{ $key }}" type="checkbox" value="1" @checked($settings->{$key}) class="h-5 w-5 rounded border-white/20 bg-ink-950 text-accent focus:ring-accent">
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-accent px-5 py-3 text-sm font-bold text-ink-950 transition hover:brightness-110">Guardar configuración</button>
            </div>
        </form>
    </div>
</x-app-layout>
