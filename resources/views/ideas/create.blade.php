<x-app-layout>
    <x-slot name="header">
        <span class="eyebrow">Publicar</span>
        <h2 class="heading mt-1">Nueva idea</h2>
        <p class="subheading">{{ auth()->user()->hasRole('profesor') ? 'Describí el sistema que necesitás y los estudiantes podrán postularse para desarrollarlo.' : 'Publicá una necesidad o propuesta para que los estudiantes se postulen.' }}</p>
    </x-slot>

    <div class="mx-auto max-w-2xl px-4 py-6">
        <form method="POST" action="{{ route('ideas.store') }}" enctype="multipart/form-data" class="panel space-y-5 p-6">
            @csrf

            <div>
                <x-input-label for="title" :value="__('Título')" />
                <x-text-input id="title" name="title" type="text" class="mt-1"
                    :value="old('title')" required autofocus spellcheck="false" placeholder="Ej. Sistema de reservas para el comedor" />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="description" :value="__('Descripción')" />
                <textarea id="description" name="description" rows="6" required spellcheck="false" class="field mt-1"
                    placeholder="Contanos con tus palabras qué necesitás, para qué lo usarías y cómo te gustaría que funcione.">{{ old('description') }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="tags" :value="__('Etiquetas (opcional)')" />
                <x-text-input id="tags" name="tags" type="text" class="mt-1"
                    :value="old('tags')" spellcheck="false" placeholder="Ej. educación, gestión, web" />
                <p class="mt-2 text-xs text-neutral-500">Creá hasta {{ \App\Models\ProjectIdea::MAX_TAGS }} etiquetas para tu idea. Separá las etiquetas con comas; sirven para que otros la encuentren.</p>
                <x-input-error :messages="$errors->get('tags')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="attachments" :value="__('Documentos e imágenes de apoyo (opcional)')" />
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <input id="attachments" name="attachments[]" type="file" multiple
                        accept=".pdf,.jpg,.jpeg,.png,.webp,.gif" class="peer sr-only" />
                    <label for="attachments" class="btn-primary cursor-pointer">
                        Seleccionar archivos
                    </label>
                    <span id="attachments-file-name" class="text-sm text-neutral-500">Ningún archivo seleccionado</span>
                </div>
                <p class="mt-2 text-xs text-neutral-500">Podés adjuntar PDFs o imágenes (JPG, PNG, WEBP o GIF) que ayuden a entender mejor tu idea. Máximo {{ \App\Models\ProjectIdea::MAX_ATTACHMENTS }} archivos por idea (10 MB por archivo).</p>
                @foreach ($errors->getMessages() as $key => $messages)
                    @if (str_starts_with($key, 'attachments'))
                        @foreach ($messages as $message)
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @endforeach
                    @endif
                @endforeach
            </div>

            <p class="rounded-xl border border-neutral-200 bg-neutral-50 p-3 text-xs text-neutral-500">
                @if (auth()->user()->hasRole('profesor'))
                    La idea se publicará como <b class="text-neutral-800">Disponible</b>. Como profesor, vos vas a revisar y aprobar los requerimientos del sistema.
                @else
                La idea se publicará como <b class="text-neutral-800">Disponible</b> para que los estudiantes puedan postularse. Recordá que se permite <b class="text-neutral-800">una idea por beneficiario</b>.
                @endif
            </p>

            <div class="flex items-center justify-end gap-2 border-t border-neutral-200 pt-4">
                <a href="{{ route('ideas.index') }}" class="btn-ghost">Cancelar</a>
                <button class="btn-primary">Publicar idea</button>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('attachments')?.addEventListener('change', function () {
            const output = document.getElementById('attachments-file-name');

            if (!output) {
                return;
            }

            if (!this.files.length) {
                output.textContent = 'Ningún archivo seleccionado';
                return;
            }

            const limit = {{ \App\Models\ProjectIdea::MAX_ATTACHMENTS }};

            if (this.files.length > limit) {
                output.textContent = `Seleccionaste ${this.files.length} archivos. El máximo es ${limit} por idea.`;
                return;
            }

            output.textContent = Array.from(this.files).map(file => file.name).join(', ');
        });
    </script>
</x-app-layout>
