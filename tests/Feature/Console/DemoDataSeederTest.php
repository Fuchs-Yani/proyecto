<?php

use App\Models\Assignment;
use App\Models\ProjectIdea;
use App\Models\ProjectQuestion;
use App\Models\ProjectRequirement;
use App\Models\ProjectUpdate;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\ExtendedDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

test('el escenario demo cubre todos los estados del sistema', function () {
    Storage::fake('public');

    $this->seed(DemoDataSeeder::class);

    expect(User::role('student')->where('career_year', 2)->count())->toBe(4)
        ->and(User::role('student')->where('career_year', 3)->count())->toBe(4)
        ->and(ProjectIdea::where('status', 'available')->count())->toBe(7)
        ->and(ProjectIdea::where('status', 'in_development')->count())->toBe(2)
        ->and(ProjectIdea::where('status', 'completed')->count())->toBe(2)
        ->and(ProjectIdea::where('status', 'cancelled')->count())->toBe(1);

    foreach (['applied', 'accepted', 'rejected', 'in_progress', 'completed', 'withdrawn'] as $status) {
        expect(Assignment::where('status', $status)->exists())->toBeTrue();
    }

    foreach (array_keys(ProjectUpdate::STAGES) as $stage) {
        expect(ProjectUpdate::where('stage', $stage)->exists())->toBeTrue();
    }

    expect(ProjectUpdate::where('status', 'pending')->exists())->toBeTrue()
        ->and(ProjectUpdate::where('status', 'rejected')->exists())->toBeTrue()
        ->and(ProjectUpdate::where('status', 'approved')->exists())->toBeTrue();

    expect(ProjectQuestion::count())->toBe(7)
        ->and(ProjectQuestion::whereNotNull('answered_at')->count())->toBe(7)
        ->and(ProjectRequirement::where('status', ProjectRequirement::STATUS_PENDING)->exists())->toBeTrue()
        ->and(ProjectRequirement::where('status', ProjectRequirement::STATUS_APPROVED)->exists())->toBeTrue();
});

test('el escenario demo incluye notificaciones de la fase de analisis', function () {
    Storage::fake('public');

    $this->seed(DemoDataSeeder::class);

    $professor = User::where('email', 'profesor@test.com')->firstOrFail();
    $otherProfessor = User::where('email', 'ricardo.salas@test.com')->firstOrFail();
    $juan = User::where('email', 'juan.perez@test.com')->firstOrFail();

    $professorTypes = $professor->notifications()->get()->map(fn ($n) => $n->data['type'] ?? null);
    $otherProfessorTypes = $otherProfessor->notifications()->get()->map(fn ($n) => $n->data['type'] ?? null);
    $juanTypes = $juan->notifications()->get()->map(fn ($n) => $n->data['type'] ?? null);

    expect($professorTypes)->toContain('project_requirement_submitted')
        ->and($professorTypes)->toContain('project_idea_submitted')
        ->and($otherProfessorTypes)->toContain('project_requirement_submitted')
        ->and($otherProfessorTypes)->toContain('project_idea_submitted')
        ->and($juanTypes)->toContain('project_question_answered');

    $this->actingAs($professor)->get('/notificaciones')
        ->assertOk()
        ->assertSee('Nueva idea para revisar')
        ->assertSee('Requerimientos para aprobar');

    $this->actingAs($otherProfessor)->get('/notificaciones')
        ->assertOk()
        ->assertSee('Nueva idea para revisar');

    $this->actingAs($juan)->get('/notificaciones')
        ->assertOk()
        ->assertSee('Respuesta del beneficiario');
});

test('el escenario demo incluye una idea pendiente de cupo y el caso de inicio con pendientes', function () {
    Storage::fake('public');

    $this->seed(DemoDataSeeder::class);

    $pendingReview = ProjectIdea::where('title', 'Sistema de turnos para el centro de salud')->firstOrFail();
    $startCandidate = ProjectIdea::where('title', 'Sistema web para mostrar animalitos en adopción')->firstOrFail();

    expect($pendingReview->status)->toBe('available')
        ->and($pendingReview->max_students)->toBeNull()
        ->and($pendingReview->isPendingReview())->toBeTrue()
        // El cupo está completo entre 1 aceptado y 1 pendiente, pero los
        // requerimientos todavía no tienen la aprobación del profesor.
        ->and($startCandidate->status)->toBe('available')
        ->and($startCandidate->max_students)->toBe(2)
        ->and($startCandidate->activeAssignmentsCount())->toBe(2)
        ->and($startCandidate->acceptedAssignmentsCount())->toBe(1)
        ->and($startCandidate->pendingAssignmentsCount())->toBe(1)
        ->and($startCandidate->requirement?->isPending())->toBeTrue()
        ->and($startCandidate->requirement?->hasBeneficiaryApproval())->toBeTrue()
        ->and($startCandidate->requirement?->hasProfessorApproval())->toBeFalse()
        ->and($startCandidate->requirementsApproved())->toBeFalse();
});

test('los paneles principales renderizan con los datos demo', function () {
    Storage::fake('public');

    $this->seed(DemoDataSeeder::class);

    $student = User::where('email', 'estudiante@test.com')->firstOrFail();
    $professor = User::where('email', 'profesor@test.com')->firstOrFail();
    $beneficiary = User::where('email', 'escuela@test.com')->firstOrFail();

    $this->actingAs($student)->get('/dashboard')
        ->assertOk()
        ->assertSee('Ideas publicadas');

    $this->actingAs($student)->get('/assignments')->assertOk();

    $this->actingAs($professor)->get('/dashboard')
        ->assertOk()
        ->assertSee('Estado de los proyectos');

    $this->actingAs($professor)->get('/avances')
        ->assertOk()
        ->assertSee('Sistema de gestión para la biblioteca escolar');

    $this->actingAs($professor)->get('/assignments?status=applied')
        ->assertOk()
        ->assertSee('Postulados');

    $this->actingAs($beneficiary)->get('/dashboard')
        ->assertOk()
        ->assertSee('Avances');

    $this->actingAs($beneficiary)->get('/mis-ideas')
        ->assertOk()
        ->assertSee('Progreso del proyecto');

    $biblioteca = ProjectIdea::where('title', 'Sistema de gestión para la biblioteca escolar')->firstOrFail();

    $this->actingAs($beneficiary)->get("/ideas/{$biblioteca->id}")
        ->assertOk()
        ->assertSee('Análisis y requerimientos')
        ->assertSee('Lista de requerimientos del sistema');
});

test('el database seeder carga todo el escenario demo con un solo comando', function () {
    Storage::fake('public');

    $this->seed();

    expect(User::where('email', 'profesor@test.com')->exists())->toBeTrue()
        ->and(User::where('email', 'estudiante@test.com')->exists())->toBeTrue()
        ->and(User::where('email', 'martina.lopez@test.com')->exists())->toBeTrue()
        ->and(User::role('student')->count())->toBe(42)
        ->and(ProjectIdea::count())->toBe(36)
        ->and(ProjectIdea::where('status', 'in_development')->count())->toBe(14)
        ->and(ProjectIdea::where('status', 'completed')->count())->toBe(10)
        ->and(Assignment::count())->toBe(45)
        ->and(ProjectUpdate::count())->toBe(83)
        ->and(ProjectQuestion::count())->toBe(7)
        ->and(ProjectRequirement::count())->toBe(26)
        ->and(Role::count())->toBe(4);
});

test('los proyectos terminados ampliados incluyen repositorio, imagen y PDFs válidos', function () {
    Storage::fake('public');

    $this->seed();

    $completed = ProjectIdea::where('status', 'completed')->get();

    expect($completed)->toHaveCount(10);

    foreach ($completed as $project) {
        $checklist = collect($project->completionChecklist());

        expect($project->repository_url)->not->toBeNull()
            ->and($project->completed_at)->not->toBeNull()
            ->and($project->final_image_path)->not->toBeNull()
            ->and($project->requirements_pdf_path)->not->toBeNull()
            ->and($project->tests_pdf_path)->not->toBeNull()
            ->and($checklist->every(fn (array $item): bool => $item['completed']))->toBeTrue()
            ->and($project->testingStageApproved())->toBeTrue()
            ->and($project->assignments()->where('status', Assignment::STATUS_COMPLETED)->exists())->toBeTrue()
            ->and(Storage::disk('public')->exists($project->final_image_path))->toBeTrue()
            ->and(Storage::disk('public')->exists($project->requirements_pdf_path))->toBeTrue()
            ->and(Storage::disk('public')->exists($project->tests_pdf_path))->toBeTrue();

        $this->get(route('completed.show', $project))
            ->assertOk()
            ->assertSee($project->final_image_path, false)
            ->assertSee($project->requirements_pdf_path, false)
            ->assertSee($project->tests_pdf_path, false);
    }
});

test('el escenario demo se puede volver a ejecutar sin duplicar datos', function () {
    Storage::fake('public');

    $this->seed(DemoDataSeeder::class);

    $counts = [
        ProjectIdea::count(),
        Assignment::count(),
        ProjectUpdate::count(),
        ProjectQuestion::count(),
        ProjectRequirement::count(),
        DB::table('notifications')->count(),
    ];

    $this->seed(DemoDataSeeder::class);

    expect([
        ProjectIdea::count(),
        Assignment::count(),
        ProjectUpdate::count(),
        ProjectQuestion::count(),
        ProjectRequirement::count(),
        DB::table('notifications')->count(),
    ])->toBe($counts)
        ->and(ProjectUpdate::where('stage', 'entrega')->count())->toBe(2)
        ->and(ProjectIdea::count())->toBe(12);
});

test('el escenario ampliado se puede volver a ejecutar sin duplicar datos', function () {
    Storage::fake('public');

    $this->seed(ExtendedDemoSeeder::class);

    $counts = [
        User::role('student')->count(),
        User::role('beneficiario')->count(),
        ProjectIdea::count(),
        Assignment::count(),
        ProjectUpdate::count(),
        ProjectRequirement::count(),
    ];

    $this->seed(ExtendedDemoSeeder::class);

    expect([
        User::role('student')->count(),
        User::role('beneficiario')->count(),
        ProjectIdea::count(),
        Assignment::count(),
        ProjectUpdate::count(),
        ProjectRequirement::count(),
    ])->toBe($counts)
        ->and(User::role('student')->count())->toBe(34)
        ->and(ProjectIdea::count())->toBe(24)
        ->and(ProjectIdea::where('status', 'in_development')->count())->toBe(12)
        ->and(ProjectIdea::where('status', 'completed')->count())->toBe(8);
});
