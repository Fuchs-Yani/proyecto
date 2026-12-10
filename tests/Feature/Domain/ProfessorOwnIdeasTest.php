<?php

use App\Models\Assignment;
use App\Models\ProjectIdea;
use App\Models\ProjectRequirement;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('el profesor puede crear ideas propias con descripcion y adjuntos opcionales', function () {
    Storage::fake('public');

    $professor = User::factory()->create();
    $professor->assignRole('profesor');

    $this->actingAs($professor)
        ->get(route('ideas.create'))
        ->assertOk()
        ->assertSee('Describí el sistema que necesitás');

    $this->actingAs($professor)
        ->post(route('ideas.store'), [
            'title' => 'Sistema de turnos',
            'description' => 'Necesito un sistema para organizar turnos de atención.',
            'attachments' => [
                UploadedFile::fake()->create('alcance.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->image('referencia.png'),
            ],
        ])
        ->assertRedirect();

    $idea = ProjectIdea::where('organizer_id', $professor->id)->firstOrFail();
    expect($idea->description)->toContain('organizar turnos')
        ->and($idea->attachments)->toHaveCount(2);

    Storage::disk('public')->assertExists($idea->attachments->first()->file_path);
});

test('ideas propias muestra solo ideas del profesor e incluye el acceso de nueva idea', function () {
    $professor = User::factory()->create();
    $professor->assignRole('profesor');
    $ownIdea = ProjectIdea::factory()->create(['organizer_id' => $professor->id, 'title' => 'Mi sistema']);

    $this->actingAs($professor)
        ->get(route('ideas.mine'))
        ->assertOk()
        ->assertSee('Ideas Propias')
        ->assertSee('Mi sistema')
        ->assertSee('Crear idea')
        ->assertSee(route('ideas.create'), false);

    expect($ownIdea->fresh()->organizer_id)->toBe($professor->id);
});

test('el acceso para crear ideas del profesor no depende de permisos antiguos en la base', function () {
    $professor = User::factory()->create();
    $professor->assignRole('profesor');
    Role::findByName('profesor')->syncPermissions(['ViewAny:ProjectIdea', 'View:ProjectIdea']);

    $this->actingAs($professor)
        ->get(route('ideas.mine'))
        ->assertOk()
        ->assertSee('Crear idea');

    $this->actingAs($professor)->get(route('ideas.create'))->assertOk();
});

test('en una idea del profesor alcanza su aprobacion para aceptar requerimientos', function () {
    $professor = User::factory()->create();
    $professor->assignRole('profesor');
    $student = User::factory()->create();
    $student->assignRole('student');

    $idea = ProjectIdea::factory()->create([
        'organizer_id' => $professor->id,
        'status' => 'available',
        'max_students' => 1,
    ]);
    Assignment::factory()->create([
        'project_idea_id' => $idea->id,
        'student_id' => $student->id,
        'status' => Assignment::STATUS_ACCEPTED,
    ]);
    $requirement = ProjectRequirement::factory()->pending()->create([
        'project_idea_id' => $idea->id,
    ]);

    $this->actingAs($professor)
        ->patch(route('ideas.requirements.approve', $idea))
        ->assertRedirect()
        ->assertSessionHas('status', 'Requerimientos aprobados por el profesor. El proyecto pasó a desarrollo.');

    expect($requirement->fresh()->isApproved())->toBeTrue()
        ->and($requirement->fresh()->hasProfessorApproval())->toBeTrue()
        ->and($requirement->fresh()->hasBeneficiaryApproval())->toBeFalse()
        ->and($idea->fresh()->status)->toBe('in_development');
});
