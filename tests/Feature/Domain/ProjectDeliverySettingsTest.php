<?php

use App\Models\ProjectDeliverySetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('el profesor puede configurar los requisitos globales desde su panel', function () {
    $professor = User::factory()->create();
    $professor->assignRole('profesor');

    $this->actingAs($professor)
        ->get(route('professor.delivery-settings.edit'))
        ->assertOk()
        ->assertSee('Requisitos de Entrega')
        ->assertSee('Etapa de Pruebas aprobada')
        ->assertSee('Imagen del sistema terminado');

    $this->actingAs($professor)
        ->patch(route('professor.delivery-settings.update'), [
            'testing_stage' => '1',
            'requirements_pdf' => '1',
            'tests_pdf' => '1',
        ])
        ->assertRedirect(route('professor.delivery-settings.edit'))
        ->assertSessionHas('status');

    expect(ProjectDeliverySetting::current()->testing_stage)->toBeTrue()
        ->and(ProjectDeliverySetting::current()->repository)->toBeFalse()
        ->and(ProjectDeliverySetting::current()->requirements_pdf)->toBeTrue()
        ->and(ProjectDeliverySetting::current()->tests_pdf)->toBeTrue()
        ->and(ProjectDeliverySetting::current()->final_image)->toBeFalse();
});

test('otros roles no pueden cambiar los requisitos globales', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)->get(route('professor.delivery-settings.edit'))->assertForbidden();
    $this->actingAs($user)->patch(route('professor.delivery-settings.update'), [])->assertForbidden();
})->with(['student', 'beneficiario']);
