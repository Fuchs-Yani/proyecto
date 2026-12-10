<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\ProjectIdea;
use App\Models\User;
use App\Notifications\ProjectCompleted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProjectCompletionController extends Controller
{
    /**
     * PATCH /ideas/{projectIdea}/repositorio
     * El equipo puede cargar el repositorio desde el inicio del proyecto.
     */
    public function updateRepository(Request $request, ProjectIdea $projectIdea): RedirectResponse
    {
        $this->authorize('updateRepository', $projectIdea);

        $data = $request->validate([
            'repository_url' => ['required', 'string', 'max:2048', 'url:http,https'],
        ], [
            'repository_url.required' => 'Ingresá el enlace del repositorio del proyecto.',
            'repository_url.url' => 'La URL del repositorio debe empezar con http:// o https://.',
            'repository_url.max' => 'La URL del repositorio es demasiado larga.',
        ]);

        $projectIdea->update([
            'repository_url' => $data['repository_url'],
        ]);

        return back()->with('status', 'Repositorio actualizado.');
    }

    /**
     * POST /ideas/{projectIdea}/finalizar
     * Cierra la entrega: exige Pruebas aprobadas, repositorio, los dos PDF y
     * la imagen del sistema finalizado.
     */
    public function complete(Request $request, ProjectIdea $projectIdea): RedirectResponse
    {
        $this->authorize('complete', $projectIdea);

        $data = $request->validate([
            'repository_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'requirements_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'tests_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'final_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'repository_url.url' => 'La URL del repositorio debe empezar con http:// o https://.',
            'repository_url.max' => 'La URL del repositorio es demasiado larga.',
            'requirements_pdf.mimes' => 'La documentación de requerimientos debe ser un archivo PDF.',
            'requirements_pdf.max' => 'La documentación de requerimientos no puede superar los 10 MB.',
            'tests_pdf.mimes' => 'La documentación de pruebas debe ser un archivo PDF.',
            'tests_pdf.max' => 'La documentación de pruebas no puede superar los 10 MB.',
            'final_image.image' => 'La imagen del sistema debe ser una imagen válida.',
            'final_image.mimes' => 'La imagen del sistema debe ser JPG, PNG o WEBP.',
            'final_image.max' => 'La imagen del sistema no puede superar los 5 MB.',
        ]);

        $newPaths = [];
        $oldPaths = [];

        try {
            $completedIdea = DB::transaction(function () use ($request, $data, $projectIdea, &$newPaths, &$oldPaths): ProjectIdea {
                $idea = ProjectIdea::whereKey($projectIdea->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($idea->status !== 'in_development') {
                    throw ValidationException::withMessages([
                        'completion' => 'Solo se puede finalizar un proyecto que está en desarrollo.',
                    ]);
                }

                if (filled($data['repository_url'] ?? null)) {
                    $idea->repository_url = $data['repository_url'];
                }

                $incomingFiles = [];

                foreach (['requirements_pdf', 'tests_pdf', 'final_image'] as $field) {
                    if ($request->hasFile($field)) {
                        $incomingFiles[] = $field;
                    }
                }

                $blockers = $idea->completionBlockers($incomingFiles);

                if ($blockers !== []) {
                    throw ValidationException::withMessages([
                        'completion' => implode(' ', $blockers),
                    ]);
                }

                if ($request->hasFile('requirements_pdf')) {
                    $oldPaths[] = $idea->requirements_pdf_path;
                    $path = $request->file('requirements_pdf')->store('project-deliverables/'.$idea->id, 'public');
                    $newPaths[] = $path;
                    $idea->requirements_pdf_path = $path;
                }

                if ($request->hasFile('tests_pdf')) {
                    $oldPaths[] = $idea->tests_pdf_path;
                    $path = $request->file('tests_pdf')->store('project-deliverables/'.$idea->id, 'public');
                    $newPaths[] = $path;
                    $idea->tests_pdf_path = $path;
                }

                if ($request->hasFile('final_image')) {
                    $oldPaths[] = $idea->final_image_path;
                    $path = $request->file('final_image')->store('project-deliverables/'.$idea->id, 'public');
                    $newPaths[] = $path;
                    $idea->final_image_path = $path;
                }

                $idea->status = 'completed';
                $idea->completed_at = now();
                $idea->completed_by = auth()->id();
                $idea->save();

                $idea->assignments()
                    ->whereIn('status', Assignment::TEAM_STATUSES)
                    ->update([
                        'status' => Assignment::STATUS_COMPLETED,
                        'finished_at' => now(),
                    ]);

                return $idea;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete(array_filter($newPaths));

            throw $exception;
        }

        Storage::disk('public')->delete(array_filter($oldPaths));

        $recipients = $completedIdea->teamMembers()
            ->push($completedIdea->organizer)
            ->filter()
            ->unique('id');

        $recipients->each(
            fn (User $user) => $user->notify(new ProjectCompleted($completedIdea)),
        );

        return redirect()
            ->route('completed.show', $completedIdea)
            ->with('status', 'Proyecto finalizado y publicado en la galería de proyectos terminados.');
    }
}
