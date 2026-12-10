<?php

use App\Models\Assignment;
use App\Models\ProjectIdea;
use App\Models\ProjectDeliverySetting;
use App\Models\ProjectUpdate;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * Crea un proyecto en desarrollo con un alumno aceptado en el equipo.
 *
 * @return array{0: ProjectIdea, 1: User, 2: User, 3: Assignment}
 */
function completionScenario(array $ideaAttributes = []): array
{
    $beneficiary = User::factory()->create(['name' => 'Escuela Primaria N° 12']);
    $beneficiary->assignRole('beneficiario');

    $student = User::factory()->create(['name' => 'Camila Rojas']);
    $student->assignRole('student');

    $idea = ProjectIdea::factory()->create(array_merge([
        'organizer_id' => $beneficiary->id,
        'title' => 'Sistema de gestión para la biblioteca escolar',
        'status' => 'in_development',
        'repository_url' => 'https://github.com/camila/biblioteca',
    ], $ideaAttributes));

    $assignment = Assignment::factory()->create([
        'project_idea_id' => $idea->id,
        'student_id' => $student->id,
        'status' => Assignment::STATUS_ACCEPTED,
        'started_at' => now()->subDays(20),
    ]);

    return [$idea, $beneficiary, $student, $assignment];
}

function completionApprovedTesting(Assignment $assignment): ProjectUpdate
{
    return ProjectUpdate::create([
        'assignment_id' => $assignment->id,
        'project_idea_id' => $assignment->project_idea_id,
        'student_id' => $assignment->student_id,
        'description' => 'Pruebas completas con casos de uso y validaciones.',
        'stage' => ProjectUpdate::STAGE_TESTING,
        'status' => ProjectUpdate::STATUS_APPROVED,
        'approved_at' => now(),
    ]);
}

test('la galeria de proyectos terminados solo muestra proyectos cerrados', function () {
    ProjectIdea::factory()->create(['title' => 'Proyecto Entregado', 'status' => 'completed', 'completed_at' => now()]);
    ProjectIdea::factory()->create(['title' => 'Proyecto En Curso', 'status' => 'in_development']);

    $this->get('/proyectos-terminados')
        ->assertOk()
        ->assertSee('Proyectos terminados')
        ->assertSee('Proyecto Entregado')
        ->assertDontSee('Proyecto En Curso');
});

test('el detalle del proyecto terminado muestra la imagen y los enlaces de la documentación', function () {
    $idea = ProjectIdea::factory()->create([
        'title' => 'Sistema de facturación',
        'status' => 'completed',
        'completed_at' => now(),
        'repository_url' => 'https://github.com/camila/facturacion',
        'requirements_pdf_path' => 'project-deliverables/1/requerimientos.pdf',
        'tests_pdf_path' => 'project-deliverables/1/pruebas.pdf',
        'final_image_path' => 'project-deliverables/1/final.png',
    ]);

    Storage::disk('public')->put($idea->requirements_pdf_path, 'pdf');
    Storage::disk('public')->put($idea->tests_pdf_path, 'pdf');
    Storage::disk('public')->put($idea->final_image_path, 'png');

    $this->get("/proyectos-terminados/{$idea->id}")
        ->assertOk()
        ->assertSee('Sistema de facturación')
        ->assertSee('https://github.com/camila/facturacion')
        ->assertSee('final.png', false)
        ->assertSee('requerimientos.pdf', false)
        ->assertSee('pruebas.pdf', false)
        ->assertDontSee('Documentación del proyecto')
        ->assertDontSee('<iframe', false);
});

test('el detalle terminado no muestra enlaces a entregables que faltan en el disco', function () {
    $idea = ProjectIdea::factory()->create([
        'status' => 'completed',
        'repository_url' => 'https://github.com/camila/facturacion',
        'requirements_pdf_path' => 'project-deliverables/missing-requirements.pdf',
        'tests_pdf_path' => 'project-deliverables/missing-tests.pdf',
        'final_image_path' => 'project-deliverables/missing-image.png',
    ]);

    $this->get("/proyectos-terminados/{$idea->id}")
        ->assertOk()
        ->assertSee('No se cargó una imagen final.')
        ->assertSee('Documento de requerimientos: no cargado.')
        ->assertSee('Informe de pruebas: no cargado.')
        ->assertDontSee('missing-requirements.pdf')
        ->assertDontSee('missing-tests.pdf')
        ->assertDontSee('missing-image.png');
});

test('un proyecto que no esta terminado no muestra su detalle como terminado', function () {
    $idea = ProjectIdea::factory()->create(['status' => 'in_development']);

    $this->get("/proyectos-terminados/{$idea->id}")->assertNotFound();
});

test('el alumno del equipo puede cargar el repositorio durante el proyecto', function () {
    [$idea, , $student] = completionScenario(['repository_url' => null]);

    $this->actingAs($student)
        ->patch("/ideas/{$idea->id}/repositorio", [
            'repository_url' => 'https://github.com/camila/biblioteca',
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Repositorio actualizado.');

    expect($idea->fresh()->repository_url)->toBe('https://github.com/camila/biblioteca');
});

test('un alumno que no integra el equipo no puede cargar el repositorio', function () {
    [$idea] = completionScenario(['repository_url' => null]);

    $outsider = User::factory()->create();
    $outsider->assignRole('student');

    $this->actingAs($outsider)
        ->patch("/ideas/{$idea->id}/repositorio", [
            'repository_url' => 'https://github.com/outsider/proyecto',
        ])
        ->assertForbidden();

    expect($idea->fresh()->repository_url)->toBeNull();
});

test('no se puede finalizar si la etapa de pruebas no esta aprobada', function () {
    [$idea, , $student] = completionScenario();

    $this->actingAs($student)
        ->post("/ideas/{$idea->id}/finalizar", [
            'requirements_pdf' => UploadedFile::fake()->create('requerimientos.pdf', 200, 'application/pdf'),
            'tests_pdf' => UploadedFile::fake()->create('pruebas.pdf', 200, 'application/pdf'),
            'final_image' => UploadedFile::fake()->image('final.png', 800, 600),
        ])
        ->assertSessionHasErrors('completion');

    expect($idea->fresh()->status)->toBe('in_development')
        ->and($idea->fresh()->completed_at)->toBeNull();
});

test('los cinco requisitos son obligatorios de forma predeterminada', function () {
    [$idea, , , $assignment] = completionScenario();
    completionApprovedTesting($assignment);

    expect(ProjectDeliverySetting::current()->only(array_keys(ProjectDeliverySetting::REQUIREMENTS)))
        ->toBe([
            'testing_stage' => true,
            'repository' => true,
            'requirements_pdf' => true,
            'tests_pdf' => true,
            'final_image' => true,
        ])
        ->and(collect($idea->completionChecklist())->pluck('required')->every(fn (bool $required): bool => $required))->toBeTrue();

    $this->actingAs($idea->assignments()->first()->student)
        ->post("/ideas/{$idea->id}/finalizar")
        ->assertSessionHasErrors('completion');
});

test('se puede finalizar sin cargar un requisito que el profesor marcó como opcional', function () {
    [$idea, , $student, $assignment] = completionScenario();
    completionApprovedTesting($assignment);

    ProjectDeliverySetting::current()->update(['final_image' => false]);

    $this->actingAs($student)
        ->post("/ideas/{$idea->id}/finalizar", [
            'requirements_pdf' => UploadedFile::fake()->create('requerimientos.pdf', 200, 'application/pdf'),
            'tests_pdf' => UploadedFile::fake()->create('pruebas.pdf', 200, 'application/pdf'),
        ])
        ->assertRedirect(route('completed.show', $idea));

    expect($idea->fresh()->status)->toBe('completed')
        ->and($idea->fresh()->final_image_path)->toBeNull();

    $this->get("/proyectos-terminados/{$idea->id}")
        ->assertOk()
        ->assertSee('Imagen final: no requerida / no cargada.');
});

test('no se puede finalizar si falta el repositorio del proyecto', function () {
    [$idea, , $student, $assignment] = completionScenario(['repository_url' => null]);
    completionApprovedTesting($assignment);

    $this->actingAs($student)
        ->post("/ideas/{$idea->id}/finalizar", [
            'requirements_pdf' => UploadedFile::fake()->create('requerimientos.pdf', 200, 'application/pdf'),
            'tests_pdf' => UploadedFile::fake()->create('pruebas.pdf', 200, 'application/pdf'),
            'final_image' => UploadedFile::fake()->image('final.png', 800, 600),
        ])
        ->assertSessionHasErrors(['completion' => 'Cargá el enlace del repositorio desde el inicio del proyecto.']);
});

test('el equipo finaliza el proyecto con repositorio, PDF y imagen', function () {
    [$idea, $beneficiary, $student, $assignment] = completionScenario();
    completionApprovedTesting($assignment);

    $this->actingAs($student)
        ->post("/ideas/{$idea->id}/finalizar", [
            'requirements_pdf' => UploadedFile::fake()->create('requerimientos.pdf', 200, 'application/pdf'),
            'tests_pdf' => UploadedFile::fake()->create('pruebas.pdf', 200, 'application/pdf'),
            'final_image' => UploadedFile::fake()->image('final.png', 800, 600),
        ])
        ->assertRedirect(route('completed.show', $idea))
        ->assertSessionHas('status', 'Proyecto finalizado y publicado en la galería de proyectos terminados.');

    $idea->refresh();
    $assignment->refresh();

    expect($idea->status)->toBe('completed')
        ->and($idea->completed_at)->not->toBeNull()
        ->and($idea->completed_by)->toBe($student->id)
        ->and($idea->requirements_pdf_path)->not->toBeNull()
        ->and($idea->tests_pdf_path)->not->toBeNull()
        ->and($idea->final_image_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($idea->requirements_pdf_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($idea->tests_pdf_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($idea->final_image_path))->toBeTrue()
        ->and($assignment->status)->toBe(Assignment::STATUS_COMPLETED)
        ->and($assignment->finished_at)->not->toBeNull()
        ->and($beneficiary->notifications()->first()?->data['type'])->toBe('project_completed')
        ->and($student->notifications()->first()?->data['type'])->toBe('project_completed')
        ->and($beneficiary->notifications()->first()?->data['url'])->toBe(route('completed.show', $idea));

    $this->get("/proyectos-terminados/{$idea->id}")
        ->assertOk()
        ->assertSee('Sistema de gestión para la biblioteca escolar');
});

test('un alumno ajeno no puede finalizar el proyecto', function () {
    [$idea, , , $assignment] = completionScenario();
    completionApprovedTesting($assignment);

    $outsider = User::factory()->create();
    $outsider->assignRole('student');

    $this->actingAs($outsider)
        ->post("/ideas/{$idea->id}/finalizar", [
            'requirements_pdf' => UploadedFile::fake()->create('requerimientos.pdf', 200, 'application/pdf'),
            'tests_pdf' => UploadedFile::fake()->create('pruebas.pdf', 200, 'application/pdf'),
            'final_image' => UploadedFile::fake()->image('final.png', 800, 600),
        ])
        ->assertForbidden();

    expect($idea->fresh()->status)->toBe('in_development');
});

test('un avance de pruebas rechazado no habilita el cierre', function () {
    [$idea, , $student, $assignment] = completionScenario();

    ProjectUpdate::create([
        'assignment_id' => $assignment->id,
        'project_idea_id' => $assignment->project_idea_id,
        'student_id' => $assignment->student_id,
        'description' => 'Pruebas rechazadas por el profesor.',
        'stage' => ProjectUpdate::STAGE_TESTING,
        'status' => ProjectUpdate::STATUS_REJECTED,
    ]);

    $this->actingAs($student)
        ->post("/ideas/{$idea->id}/finalizar", [
            'requirements_pdf' => UploadedFile::fake()->create('requerimientos.pdf', 200, 'application/pdf'),
            'tests_pdf' => UploadedFile::fake()->create('pruebas.pdf', 200, 'application/pdf'),
            'final_image' => UploadedFile::fake()->image('final.png', 800, 600),
        ])
        ->assertSessionHasErrors('completion');

    expect($idea->fresh()->status)->toBe('in_development');
});

test('el panel muestra la seccion de proyectos terminados para el administrador', function () {
    [$idea, , $student, $assignment] = completionScenario();
    completionApprovedTesting($assignment);
    $idea->update(['status' => 'completed', 'completed_at' => now()]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get('/admin/completed-projects')
        ->assertOk()
        ->assertSee('Proyectos terminados')
        ->assertSee('Sistema de gestión para la biblioteca escolar');

    $this->actingAs($admin)
        ->get("/admin/completed-projects/{$idea->id}")
        ->assertOk()
        ->assertSee('Sistema de gestión para la biblioteca escolar');
});

test('la navegacion principal incluye el enlace a proyectos terminados', function () {
    $this->get('/ideas')
        ->assertOk()
        ->assertSee('Proyectos terminados')
        ->assertSee(route('completed.index'), false);
});
