<x-guest-layout>
    <div class="text-center">
        <span class="eyebrow">IDEATÓN</span>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-neutral-900">Crear cuenta</h1>
        <p class="mt-1 text-sm text-neutral-500">Sumate a la comunidad que resuelve necesidades reales.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Nombre y apellido')" />
            <x-text-input id="name" class="mt-1" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Ej. Ana Gómez" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="tu@correo.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="role" :value="__('¿Cómo vas a participar?')" />
            <select id="role" name="role" onchange="toggleRoleFields()" class="field mt-1" required>
                <option value="" disabled {{ old('role') ? '' : 'selected' }}>Seleccioná tu perfil</option>
                <option value="beneficiario" {{ old('role') == 'beneficiario' ? 'selected' : '' }}>Beneficiario</option>
                <option value="profesor" {{ old('role') == 'profesor' ? 'selected' : '' }}>Profesor</option>
                <option value="student" {{ old('role') == 'student' ? 'selected' : '' }}>Estudiante</option>
            </select>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>

        <div id="career_year_container" style="display: {{ old('role') === 'student' ? 'block' : 'none' }};">
            <x-input-label :value="__('Año de la carrera')" />
            <p class="mt-1 text-xs text-neutral-500">Seleccioná una sola opción.</p>
            <div class="mt-2 grid grid-cols-2 gap-3">
                <label class="block cursor-pointer">
                    <input type="radio" name="career_year" value="2" class="peer sr-only" @checked(old('career_year') == 2)>
                    <span class="flex items-center justify-center rounded-xl border border-neutral-200 bg-neutral-100 px-4 py-3 text-sm font-semibold text-neutral-700 transition hover:border-neutral-300 peer-checked:border-accent peer-checked:bg-accent peer-checked:text-neutral-900 peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">
                        2° año
                    </span>
                </label>
                <label class="block cursor-pointer">
                    <input type="radio" name="career_year" value="3" class="peer sr-only" @checked(old('career_year') == 3)>
                    <span class="flex items-center justify-center rounded-xl border border-neutral-200 bg-neutral-100 px-4 py-3 text-sm font-semibold text-neutral-700 transition hover:border-neutral-300 peer-checked:border-accent peer-checked:bg-accent peer-checked:text-neutral-900 peer-focus-visible:ring-2 peer-focus-visible:ring-accent/40">
                        3° año
                    </span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('career_year')" class="mt-2" />
        </div>

        <div id="institution_container" style="display: {{ old('role') === 'beneficiario' ? 'block' : 'none' }};">
            <x-input-label for="institution_name" :value="__('Institución u organización (opcional)')" />
            <x-text-input id="institution_name" class="mt-1" type="text" name="institution_name" :value="old('institution_name')" placeholder="Ej. Nombre de la institución" />
            <x-input-error :messages="$errors->get('institution_name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input id="password" class="mt-1" type="password" name="password" required autocomplete="new-password" placeholder="Mínimo 8 caracteres" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" />
            <x-text-input id="password_confirmation" class="mt-1" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repetí la contraseña" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button class="btn-primary w-full">{{ __('Crear cuenta') }}</button>

        <p class="pt-2 text-center text-sm text-neutral-500">
            ¿Ya tenés cuenta?
            <a href="{{ route('login') }}" class="font-semibold text-amber-700 hover:text-neutral-900">Ingresá</a>
            <span class="text-neutral-700">·</span>
            <a href="{{ route('ideas.index') }}" class="text-neutral-500 underline underline-offset-2 hover:text-neutral-900">Explorar proyectos</a>
        </p>
    </form>

    <!-- Script JavaScript para mostrar/ocultar los campos según el rol -->
    <script>
        function toggleRoleFields() {
            const roleSelect = document.getElementById('role');
            const institutionContainer = document.getElementById('institution_container');
            const careerYearContainer = document.getElementById('career_year_container');
            const careerYearRadios = document.querySelectorAll('input[name="career_year"]');

            const isBeneficiary = roleSelect.value === 'beneficiario';
            const isStudent = roleSelect.value === 'student';

            institutionContainer.style.display = isBeneficiary ? 'block' : 'none';
            if (!isBeneficiary) {
                document.getElementById('institution_name').value = ''; // Limpia el campo si cambia de opción
            }

            careerYearContainer.style.display = isStudent ? 'block' : 'none';
            careerYearRadios.forEach(function (radio) {
                radio.required = isStudent;
                if (!isStudent) {
                    radio.checked = false; // Limpia el año si cambia de opción
                }
            });
        }

        toggleRoleFields();
    </script>
</x-guest-layout>
