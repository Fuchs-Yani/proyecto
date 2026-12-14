<x-app-layout>
    <x-slot name="header">
        <div>
            <span class="eyebrow">Cuenta</span>
            <h2 class="heading mt-1">Mi perfil</h2>
            <p class="subheading">Actualizá tus datos personales, tu foto y tu contraseña.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-5 px-4 py-6">
        @if (session('status') === 'profile-updated')
            <x-flash-toast message="Perfil actualizado correctamente." />
        @elseif (session('status') === 'password-updated')
            <x-flash-toast message="Contraseña actualizada correctamente." />
        @endif

        <section class="panel p-5">
            <div class="flex flex-wrap items-center gap-4 border-b border-neutral-200 pb-5">
                <x-avatar :user="$user" size="h-20 w-20" />

                <div class="min-w-0">
                    <p class="truncate text-lg font-bold text-neutral-900">{{ $user->name }}</p>
                    <p class="truncate text-sm text-neutral-500">{{ $user->email }}</p>

                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        @if (filled($user->roleLabel()))
                            <span class="badge badge-accent">
                                {{ $user->roleLabel() }}
                            </span>
                        @endif

                        @if ($user->career_year)
                            <span class="badge badge-aqua">
                                {{ $user->career_year }}° año
                            </span>
                        @endif

                        @if (filled($user->institution_name))
                            <span class="badge">
                                {{ $user->institution_name }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-5">
                @include('profile.partials.update-profile-information-form')
            </div>
        </section>

        <section class="panel p-5">
            @include('profile.partials.update-password-form')
        </section>

        <section class="rounded-2xl border border-rose-300 bg-rose-50 p-5">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</x-app-layout>
