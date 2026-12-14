<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Requisitos de Entrega</h1>
            <p class="mt-1 text-sm text-neutral-500">Elegí qué condiciones serán obligatorias para finalizar cualquier proyecto.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-toast />

        <form method="POST" action="{{ route('professor.delivery-settings.update') }}" class="space-y-6">
            @csrf
            @method('PATCH')

            <div class="overflow-hidden rounded-2xl border border-neutral-200 bg-ink-900/70">
                @foreach ($requirements as $key => $requirement)
                    <label for="requirement-{{ $key }}" class="flex cursor-pointer items-center justify-between gap-6 border-b border-neutral-200 p-5 last:border-b-0 hover:bg-neutral-100">
                        <span>
                            <span class="block font-semibold text-neutral-900">{{ $requirement['label'] }}</span>
                            <span class="mt-1 block text-sm text-neutral-500">{{ $requirement['hint'] }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-3">
                            <span class="text-xs font-medium text-neutral-500">Obligatorio</span>
                            <input id="requirement-{{ $key }}" name="{{ $key }}" type="checkbox" value="1" @checked($settings->{$key}) class="h-5 w-5 rounded border-2 border-neutral-500 bg-white text-amber-600 focus:ring-2 focus:ring-amber-400">
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-accent px-5 py-3 text-sm font-bold text-neutral-900 transition hover:brightness-110">Guardar configuración</button>
            </div>
        </form>
    </div>
</x-app-layout>
