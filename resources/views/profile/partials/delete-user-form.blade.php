<section class="space-y-4">
    <header>
        <h3 class="text-base font-bold text-rose-600">Eliminar cuenta</h3>
        <p class="mt-1 text-sm text-neutral-500">
            Al eliminar tu cuenta se borran tus datos y proyectos. Esta acción no se puede deshacer.
        </p>
    </header>

    <button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="btn-danger"
    >
        Eliminar cuenta
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-neutral-900">¿Seguro que querés eliminar tu cuenta?</h2>

            <p class="mt-2 text-sm text-neutral-500">
                Se borrarán todos tus datos de forma permanente. Ingresá tu contraseña para confirmar.
            </p>

            <div class="mt-5">
                <x-input-label for="password" value="{{ __('Contraseña') }}" class="sr-only" />
                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1"
                    placeholder="{{ __('Contraseña') }}"
                    autocomplete="current-password"
                    required
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="btn-ghost"
                >
                    Cancelar
                </button>

                <button type="submit" class="btn-danger">
                    Eliminar cuenta
                </button>
            </div>
        </form>
    </x-modal>
</section>
