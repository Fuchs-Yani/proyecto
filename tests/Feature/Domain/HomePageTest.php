<?php

use App\Models\Assignment;
use App\Models\ProjectIdea;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

/**
 * La portada debe reflejar los registros reales de la base de datos, sin
 * valores hardcodeados.
 */
beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('la portada muestra los conteos reales de la base de datos', function () {
    $beneficiary = User::factory()->create(['name' => 'Biblioteca Demo']);
    $beneficiary->assignRole('beneficiario');

    $students = User::factory()->count(3)->create();
    $students->each->assignRole('student');

    ProjectIdea::factory()->create([
        'organizer_id' => $beneficiary->id,
        'title' => 'Proyecto terminado de prueba',
        'status' => 'completed',
        'completed_at' => now(),
    ]);

    ProjectIdea::factory()->count(2)->create([
        'organizer_id' => $beneficiary->id,
        'status' => 'in_development',
    ]);

    ProjectIdea::factory()->create([
        'organizer_id' => $beneficiary->id,
        'status' => 'available',
    ]);

    Assignment::factory()->create([
        'project_idea_id' => ProjectIdea::where('status', 'in_development')->first()->id,
        'student_id' => $students->first()->id,
        'status' => Assignment::STATUS_IN_PROGRESS,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Proyectos terminados')
        ->assertSee('Estudiantes registrados')
        ->assertSee('Beneficiarios registrados')
        ->assertViewHas('stats', function (array $stats) {
            return $stats['completed']['value'] === 1
                && $stats['in_development']['value'] === 2
                && $stats['ideas']['value'] === 4
                && $stats['students']['value'] === 3
                && $stats['beneficiaries']['value'] === 1
                && $stats['applications']['value'] === 1;
        });
});

test('la portada actualiza los conteos al crear nuevos registros', function () {
    $this->get('/')
        ->assertViewHas('stats', fn (array $stats) => $stats['completed']['value'] === 0
            && $stats['students']['value'] === 0);

    $student = User::factory()->create();
    $student->assignRole('student');

    ProjectIdea::factory()->create(['status' => 'completed', 'completed_at' => now()]);

    $this->get('/')
        ->assertViewHas('stats', fn (array $stats) => $stats['completed']['value'] === 1
            && $stats['students']['value'] === 1);
});
