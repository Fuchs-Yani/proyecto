<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\ProjectIdea;
use App\Models\ProjectRequirement;
use App\Models\ProjectUpdate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Amplía el escenario demo con más alumnos, beneficiarios y proyectos en
 * todos los estados del ciclo de vida.
 *
 * Los proyectos terminados incluyen repositorio, PDF de requerimientos,
 * informe de pruebas e imagen final generados en storage/app/public, por lo
 * que se pueden abrir desde "Proyectos terminados" sin enlaces rotos.
 *
 * Es idempotente: se puede ejecutar junto con `php artisan db:seed` o
 * `migrate:fresh --seed` sin duplicar registros.
 */
class ExtendedDemoSeeder extends Seeder
{
    private User $professor;

    /**
     * @var array<string, User>
     */
    private array $students = [];

    /**
     * @var array<string, User>
     */
    private array $beneficiaries = [];

    /**
     * @var array<string, ProjectIdea>
     */
    private array $projects = [];

    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $this->professor = User::where('email', 'profesor@test.com')->first()
            ?? User::factory()->create(['name' => 'Profesor de Prueba', 'email' => 'profesor@test.com']);
        $this->professor->syncRoles(['profesor']);

        $this->seedStudents();
        $this->seedBeneficiaries();
        $this->seedProjects();
        $this->seedTeams();
        $this->seedRequirements();
        $this->seedUpdates();

        $this->command?->info('Datos ampliados: 34 alumnos, 24 beneficiarios y 24 proyectos en distintos estados.');
    }

    private function seedStudents(): void
    {
        $students = [
            ['key' => 'martina', 'name' => 'Martina López', 'email' => 'martina.lopez@test.com', 'year' => 2],
            ['key' => 'santiago', 'name' => 'Santiago Ferreyra', 'email' => 'santiago.ferreyra@test.com', 'year' => 2],
            ['key' => 'julieta', 'name' => 'Julieta Benítez', 'email' => 'julieta.benitez@test.com', 'year' => 2],
            ['key' => 'tomas', 'name' => 'Tomás Aguirre', 'email' => 'tomas.aguirre@test.com', 'year' => 2],
            ['key' => 'emilia', 'name' => 'Emilia Cabrera', 'email' => 'emilia.cabrera@test.com', 'year' => 2],
            ['key' => 'benjamin', 'name' => 'Benjamín Sosa', 'email' => 'benjamin.sosa@test.com', 'year' => 3],
            ['key' => 'martina_q', 'name' => 'Martina Quiroga', 'email' => 'martina.quiroga@test.com', 'year' => 3],
            ['key' => 'joaquin', 'name' => 'Joaquín Molina', 'email' => 'joaquin.molina@test.com', 'year' => 3],
            ['key' => 'renata', 'name' => 'Renata Villalba', 'email' => 'renata.villalba@test.com', 'year' => 3],
            ['key' => 'thiago', 'name' => 'Thiago Coronel', 'email' => 'thiago.coronel@test.com', 'year' => 3],
            ['key' => 'mia', 'name' => 'Mía Godoy', 'email' => 'mia.godoy@test.com', 'year' => 3],
            ['key' => 'bautista', 'name' => 'Bautista Paredes', 'email' => 'bautista.paredes@test.com', 'year' => 2],
            ['key' => 'abril', 'name' => 'Abril Navarro', 'email' => 'abril.navarro@test.com', 'year' => 2],
            ['key' => 'franco', 'name' => 'Franco Medina', 'email' => 'franco.medina@test.com', 'year' => 2],
            ['key' => 'catalina', 'name' => 'Catalina Herrera', 'email' => 'catalina.herrera@test.com', 'year' => 3],
            ['key' => 'facundo', 'name' => 'Facundo Ríos', 'email' => 'facundo.rios@test.com', 'year' => 2],
            ['key' => 'lucia', 'name' => 'Lucía Sosa', 'email' => 'lucia.sosa@test.com', 'year' => 3],
            ['key' => 'ignacio', 'name' => 'Ignacio Molina', 'email' => 'ignacio.molina@test.com', 'year' => 2],
            ['key' => 'valentina_c', 'name' => 'Valentina Castro', 'email' => 'valentina.castro@test.com', 'year' => 3],
            ['key' => 'ramiro', 'name' => 'Ramiro Paz', 'email' => 'ramiro.paz@test.com', 'year' => 2],
            ['key' => 'delfina', 'name' => 'Delfina Ortiz', 'email' => 'delfina.ortiz@test.com', 'year' => 3],
            ['key' => 'santiago_l', 'name' => 'Santiago Luna', 'email' => 'santiago.luna@test.com', 'year' => 2],
            ['key' => 'agostina', 'name' => 'Agostina Vega', 'email' => 'agostina.vega@test.com', 'year' => 2],
            ['key' => 'bruno', 'name' => 'Bruno Cáceres', 'email' => 'bruno.caceres@test.com', 'year' => 3],
            ['key' => 'carla', 'name' => 'Carla Domínguez', 'email' => 'carla.dominguez@test.com', 'year' => 2],
            ['key' => 'dylan', 'name' => 'Dylan Acosta', 'email' => 'dylan.acosta@test.com', 'year' => 3],
            ['key' => 'elena', 'name' => 'Elena Figueroa', 'email' => 'elena.figueroa@test.com', 'year' => 2],
            ['key' => 'federico', 'name' => 'Federico Quiroga', 'email' => 'federico.quiroga@test.com', 'year' => 3],
            ['key' => 'guadalupe', 'name' => 'Guadalupe Silva', 'email' => 'guadalupe.silva@test.com', 'year' => 2],
            ['key' => 'hernan', 'name' => 'Hernán Cabrera', 'email' => 'hernan.cabrera@test.com', 'year' => 3],
            ['key' => 'isabel', 'name' => 'Isabel Romero', 'email' => 'isabel.romero@test.com', 'year' => 2],
            ['key' => 'julian', 'name' => 'Julián Ibáñez', 'email' => 'julian.ibanez@test.com', 'year' => 3],
            ['key' => 'karen', 'name' => 'Karen Álvarez', 'email' => 'karen.alvarez@test.com', 'year' => 2],
            ['key' => 'leandro', 'name' => 'Leandro Suárez', 'email' => 'leandro.suarez@test.com', 'year' => 3],
        ];

        foreach ($students as $student) {
            $user = User::updateOrCreate(
                ['email' => $student['email']],
                [
                    'name' => $student['name'],
                    'password' => Hash::make('password123'),
                    'career_year' => $student['year'],
                ],
            );

            $user->syncRoles(['student']);

            $this->students[$student['key']] = $user;
        }
    }

    private function seedBeneficiaries(): void
    {
        $beneficiaries = [
            ['key' => 'biblioteca', 'name' => 'Biblioteca Popular José Hernández', 'email' => 'biblioteca@demo.com'],
            ['key' => 'cooperativa', 'name' => 'Cooperativa Textil La Unión', 'email' => 'cooperativa@demo.com'],
            ['key' => 'hogar', 'name' => 'Hogar de Día Los Cedros', 'email' => 'hogar@demo.com'],
            ['key' => 'club', 'name' => 'Club Atlético Defensores del Norte', 'email' => 'club@demo.com'],
        ];

        foreach ($beneficiaries as $beneficiary) {
            // Conserva las cuentas de versiones anteriores para poder
            // encontrar y reasignar sus proyectos durante la actualización.
            $user = User::where('email', $beneficiary['email'])->first();

            if ($user !== null) {
                $this->beneficiaries[$beneficiary['key']] = $user;
            }
        }
    }

    private function beneficiaryForProject(string $projectKey, string $title): User
    {
        $user = User::updateOrCreate(
            ['email' => 'idea.'.str($projectKey)->slug().'@demo.com'],
            [
                'name' => 'Beneficiario de '.$title,
                'password' => Hash::make('password123'),
                'institution_name' => 'Organización de '.$title,
            ],
        );

        $user->syncRoles(['beneficiario']);

        return $user;
    }

    private function seedProjects(): void
    {
        $projects = [
            'tramites' => [
                'title' => 'Portal de trámites para la biblioteca popular',
                'organizer' => 'biblioteca',
                'description' => 'Portal para que los socios consulten el catálogo, reserven materiales y soliciten turnos de atención sin acercarse a la sede.',
                'status' => 'available',
                'max_students' => null,
                'accent' => '#1D4ED8',
            ],
            'stock' => [
                'title' => 'Sistema de stock para la cooperativa textil',
                'organizer' => 'cooperativa',
                'description' => 'Control de insumos, telas y prendas terminadas, con alertas de stock mínimo y reportes de producción por taller.',
                'status' => 'available',
                'max_students' => 2,
                'accent' => '#B45309',
            ],
            'hogar' => [
                'title' => 'Gestión de actividades para el hogar de día',
                'organizer' => 'hogar',
                'description' => 'Agenda de talleres, asistencia de participantes y comunicación con las familias del hogar de día.',
                'status' => 'available',
                'max_students' => 2,
                'accent' => '#0F766E',
            ],
            'club_socios' => [
                'title' => 'Sistema de socios y cuotas para el club',
                'organizer' => 'club',
                'description' => 'Registro de socios, control de cuotas sociales y generación de recibos para el club del barrio.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#15803D',
            ],
            'turnos' => [
                'title' => 'Turnos y recordatorios para la cooperativa',
                'organizer' => 'cooperativa',
                'description' => 'Reserva de turnos para trámites internos y recordatorios automáticos a los asociados de la cooperativa.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#7C3AED',
            ],
            'catalogo' => [
                'title' => 'Catálogo móvil de la biblioteca',
                'organizer' => 'biblioteca',
                'description' => 'Aplicación móvil para consultar disponibilidad de libros y renovar préstamos desde el teléfono.',
                'status' => 'cancelled',
                'max_students' => 2,
                'accent' => '#BE123C',
                'cancellation_reason' => 'La biblioteca decidió priorizar el portal de trámites y postergar la aplicación móvil.',
                'cancelled_days' => 8,
            ],
            'salas' => [
                'title' => 'Reserva de salas para la biblioteca popular',
                'organizer' => 'biblioteca',
                'description' => 'Sistema para reservar salas de estudio y espacios de taller, con calendario y confirmación por correo.',
                'status' => 'completed',
                'max_students' => 2,
                'accent' => '#1E40AF',
                'completed_days' => 48,
            ],
            'pedidos' => [
                'title' => 'Gestión de pedidos para la cooperativa textil',
                'organizer' => 'cooperativa',
                'description' => 'Recepción de pedidos mayoristas, seguimiento de estados y cálculo automático de entregas.',
                'status' => 'completed',
                'max_students' => 2,
                'accent' => '#92400E',
                'completed_days' => 62,
            ],
            'seguimiento' => [
                'title' => 'Seguimiento de participantes del hogar de día',
                'organizer' => 'hogar',
                'description' => 'Registro de asistencia, talleres y observaciones del equipo interdisciplinario del hogar.',
                'status' => 'completed',
                'max_students' => 1,
                'accent' => '#115E59',
                'completed_days' => 75,
            ],
            'acceso' => [
                'title' => 'Control de acceso para el club',
                'organizer' => 'club',
                'description' => 'Validación de cuotas al ingresar, registro de visitantes y reportes de uso de las instalaciones.',
                'status' => 'completed',
                'max_students' => 2,
                'accent' => '#166534',
                'completed_days' => 30,
            ],
            'prestamos' => [
                'title' => 'Sistema de préstamos de la biblioteca',
                'organizer' => 'biblioteca',
                'description' => 'Catálogo con disponibilidad en tiempo real, reservas, renovaciones y avisos automáticos de vencimiento para los socios.',
                'status' => 'completed',
                'max_students' => 2,
                'accent' => '#2563EB',
                'completed_days' => 22,
            ],
            'produccion' => [
                'title' => 'Tablero de producción para la cooperativa',
                'organizer' => 'cooperativa',
                'description' => 'Seguimiento de órdenes por taller, control de materiales y reportes de productividad para la cooperativa textil.',
                'status' => 'completed',
                'max_students' => 2,
                'accent' => '#C2410C',
                'completed_days' => 40,
            ],
            'talleres' => [
                'title' => 'Inscripción a talleres del hogar de día',
                'organizer' => 'hogar',
                'description' => 'Inscripción en línea a los talleres, listas de asistencia por encuentro y comunicación con las familias del hogar.',
                'status' => 'completed',
                'max_students' => 2,
                'accent' => '#0D9488',
                'completed_days' => 55,
            ],
            'eventos' => [
                'title' => 'Gestión de eventos deportivos del club',
                'organizer' => 'club',
                'description' => 'Calendario de eventos y canchas, inscripción de equipos, resultados y tablas de posiciones del club.',
                'status' => 'completed',
                'max_students' => 2,
                'accent' => '#4D7C0F',
                'completed_days' => 18,
            ],
            'diagnostico' => [
                'title' => 'Diagnóstico digital para el hogar de día',
                'organizer' => 'hogar',
                'description' => 'Relevamiento y primeras pantallas para digitalizar las planillas de seguimiento del hogar.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#0E7490',
            ],
            'agenda' => [
                'title' => 'Agenda de turnos para la biblioteca',
                'organizer' => 'biblioteca',
                'description' => 'Agenda de atención para socios con reservas, recordatorios y disponibilidad de cada puesto de trabajo.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#1D4ED8',
                'repository' => true,
            ],
            'inventario' => [
                'title' => 'Inventario de insumos para la cooperativa',
                'organizer' => 'cooperativa',
                'description' => 'Control de telas, hilos y avíos con alertas de stock mínimo y trazabilidad por lote de producción.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#B45309',
            ],
            'pagos' => [
                'title' => 'Control de pagos del club',
                'organizer' => 'club',
                'description' => 'Registro de cuotas, medios de pago y comprobantes para la administración del club.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#15803D',
                'repository' => true,
            ],
            'seguimiento_hogar' => [
                'title' => 'Seguimiento de egresados del hogar',
                'organizer' => 'hogar',
                'description' => 'Fichas de seguimiento posteriores al egreso y contacto periódico con los participantes del hogar.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#7C3AED',
            ],
            'donaciones' => [
                'title' => 'Sistema de donaciones para la biblioteca',
                'organizer' => 'biblioteca',
                'description' => 'Registro de donaciones de libros y materiales, con inventario, agradecimientos y reportes para la biblioteca.',
                'status' => 'in_development',
                'max_students' => 2,
                'started_early' => true,
                'accent' => '#0F766E',
                'repository' => true,
            ],
            'reservas' => [
                'title' => 'Reservas de indumentaria para la cooperativa',
                'organizer' => 'cooperativa',
                'description' => 'Reserva de prendas y uniformes por talle, con control de disponibilidad y entregas programadas.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#BE123C',
            ],
            'membresias' => [
                'title' => 'Membresías del club',
                'organizer' => 'club',
                'description' => 'Alta de socios, categorías y beneficios, con renovación anual y credencial digital.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#6D28D9',
            ],
            'fichas' => [
                'title' => 'Fichas médicas del hogar de día',
                'organizer' => 'hogar',
                'description' => 'Historia clínica básica, medicación y observaciones del equipo de salud del hogar.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#115E59',
                'repository' => true,
            ],
            'catalogo_coop' => [
                'title' => 'Catálogo de productos de la cooperativa',
                'organizer' => 'cooperativa',
                'description' => 'Catálogo web de productos textiles con precios, stock disponible y pedidos mayoristas.',
                'status' => 'in_development',
                'max_students' => 2,
                'accent' => '#C2410C',
            ],
        ];

        $legacyOrganizerIds = collect($this->beneficiaries)
            ->map(fn (User $beneficiary): int => $beneficiary->id)
            ->all();

        foreach ($projects as $key => $data) {
            $beneficiary = $this->beneficiaryForProject($key, $data['title']);
            $organizerIds = [...$legacyOrganizerIds, $beneficiary->id];
            $idea = ProjectIdea::query()
                ->where('title', $data['title'])
                ->whereIn('organizer_id', $organizerIds)
                ->first();

            $attributes = [
                'organizer_id' => $beneficiary->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'status' => $data['status'],
                'max_students' => $data['max_students'],
                'started_early' => (bool) ($data['started_early'] ?? false),
                'cancellation_reason' => $data['cancellation_reason'] ?? null,
                'cancelled_at' => isset($data['cancelled_days']) ? now()->subDays($data['cancelled_days']) : null,
                'completed_at' => isset($data['completed_days']) ? now()->subDays($data['completed_days']) : null,
                'completed_by' => $data['status'] === 'completed' ? $this->professor->id : null,
                'repository_url' => ($data['repository'] ?? ($data['status'] === 'completed'))
                    ? 'https://github.com/ideaton-demo/'.str($data['title'])->slug()
                    : null,
            ];

            if ($idea === null) {
                $idea = ProjectIdea::create($attributes);
            } else {
                $idea->update($attributes);
            }

            // Recrea la actividad para que el seeder sea idempotente.
            $idea->assignments()->with('updates.images')->get()->each(
                fn (Assignment $assignment) => $assignment->delete(),
            );
            $idea->requirement()->delete();

            if ($data['status'] === 'completed') {
                $this->seedCompletedDeliverables($idea, $data['accent']);
            }

            $this->projects[$key] = $idea;
        }
    }

    private function seedTeams(): void
    {
        $teams = [
            'stock' => [
                ['student' => 'martina', 'status' => Assignment::STATUS_APPLIED, 'applied_days' => 5],
            ],
            'hogar' => [
                ['student' => 'santiago', 'status' => Assignment::STATUS_ACCEPTED, 'applied_days' => 14, 'started_days' => 12],
                ['student' => 'julieta', 'status' => Assignment::STATUS_ACCEPTED, 'applied_days' => 13, 'started_days' => 12],
            ],
            'club_socios' => [
                ['student' => 'tomas', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 35, 'started_days' => 33],
                ['student' => 'emilia', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 34, 'started_days' => 33],
            ],
            'turnos' => [
                ['student' => 'benjamin', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 30, 'started_days' => 28],
                ['student' => 'martina_q', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 29, 'started_days' => 28],
            ],
            'salas' => [
                ['student' => 'joaquin', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 80, 'started_days' => 78, 'finished_days' => 48],
                ['student' => 'renata', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 79, 'started_days' => 78, 'finished_days' => 48],
            ],
            'pedidos' => [
                ['student' => 'thiago', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 95, 'started_days' => 93, 'finished_days' => 62],
                ['student' => 'mia', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 94, 'started_days' => 93, 'finished_days' => 62],
            ],
            'seguimiento' => [
                ['student' => 'bautista', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 110, 'started_days' => 108, 'finished_days' => 75],
            ],
            'acceso' => [
                ['student' => 'abril', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 70, 'started_days' => 68, 'finished_days' => 30],
                ['student' => 'franco', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 69, 'started_days' => 68, 'finished_days' => 30],
            ],
            'prestamos' => [
                ['student' => 'catalina', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 52, 'started_days' => 50, 'finished_days' => 22],
                ['student' => 'facundo', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 51, 'started_days' => 50, 'finished_days' => 22],
            ],
            'produccion' => [
                ['student' => 'lucia', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 70, 'started_days' => 68, 'finished_days' => 40],
                ['student' => 'ignacio', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 69, 'started_days' => 68, 'finished_days' => 40],
            ],
            'talleres' => [
                ['student' => 'valentina_c', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 85, 'started_days' => 83, 'finished_days' => 55],
                ['student' => 'ramiro', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 84, 'started_days' => 83, 'finished_days' => 55],
            ],
            'eventos' => [
                ['student' => 'delfina', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 48, 'started_days' => 46, 'finished_days' => 18],
                ['student' => 'santiago_l', 'status' => Assignment::STATUS_COMPLETED, 'applied_days' => 47, 'started_days' => 46, 'finished_days' => 18],
            ],
            'diagnostico' => [
                ['student' => 'agostina', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 12, 'started_days' => 10],
            ],
            'agenda' => [
                ['student' => 'bruno', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 25, 'started_days' => 23],
            ],
            'inventario' => [
                ['student' => 'carla', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 28, 'started_days' => 26],
            ],
            'pagos' => [
                ['student' => 'dylan', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 33, 'started_days' => 31],
                ['student' => 'elena', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 32, 'started_days' => 31],
            ],
            'seguimiento_hogar' => [
                ['student' => 'federico', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 38, 'started_days' => 36],
            ],
            'donaciones' => [
                ['student' => 'guadalupe', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 48, 'started_days' => 46],
            ],
            'reservas' => [
                ['student' => 'hernan', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 52, 'started_days' => 50],
            ],
            'membresias' => [
                ['student' => 'isabel', 'status' => Assignment::STATUS_ACCEPTED, 'applied_days' => 9, 'started_days' => 7],
            ],
            'fichas' => [
                ['student' => 'julian', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 58, 'started_days' => 56],
            ],
            'catalogo_coop' => [
                ['student' => 'karen', 'status' => Assignment::STATUS_IN_PROGRESS, 'applied_days' => 18, 'started_days' => 16],
                ['student' => 'leandro', 'status' => Assignment::STATUS_APPLIED, 'applied_days' => 4],
            ],
        ];

        foreach ($teams as $projectKey => $members) {
            foreach ($members as $member) {
                Assignment::create([
                    'project_idea_id' => $this->projects[$projectKey]->id,
                    'student_id' => $this->students[$member['student']]->id,
                    'status' => $member['status'],
                    'applied_at' => now()->subDays($member['applied_days']),
                    'started_at' => isset($member['started_days']) ? now()->subDays($member['started_days']) : null,
                    'finished_at' => isset($member['finished_days']) ? now()->subDays($member['finished_days']) : null,
                ]);
            }
        }
    }

    private function seedRequirements(): void
    {
        $requirements = [
            'hogar' => [
                'content' => "Registrar talleres y actividades.\nTomar asistencia diaria de los participantes.\nEnviar un resumen semanal a las familias.",
                'pending' => true,
            ],
            'club_socios' => [
                'content' => "Administrar socios y categorías.\nRegistrar el pago de cuotas.\nEmitir recibos y reportes mensuales.",
                'pending' => false,
            ],
            'turnos' => [
                'content' => "Reservar turnos por tipo de trámite.\nEnviar recordatorios por correo.\nPermitir al operador reprogramar turnos.",
                'pending' => false,
            ],
            'salas' => [
                'content' => "Calendario de salas disponibles.\nReserva con confirmación por correo.\nPanel de administración para la biblioteca.",
                'pending' => false,
            ],
            'pedidos' => [
                'content' => "Carga de pedidos mayoristas.\nSeguimiento de estados de producción.\nCálculo de fechas de entrega.",
                'pending' => false,
            ],
            'seguimiento' => [
                'content' => "Ficha de cada participante.\nRegistro de asistencia y talleres.\nObservaciones del equipo interdisciplinario.",
                'pending' => false,
            ],
            'acceso' => [
                'content' => "Validar la cuota del socio al ingresar.\nRegistrar visitantes.\nReportes de uso por día y por actividad.",
                'pending' => false,
            ],
            'prestamos' => [
                'content' => "Catálogo con disponibilidad en tiempo real.\nReserva y renovación de préstamos.\nNotificaciones automáticas de vencimiento.",
                'pending' => false,
            ],
            'produccion' => [
                'content' => "Órdenes de producción por taller.\nControl de avance y consumo de materiales.\nReportes de productividad.",
                'pending' => false,
            ],
            'talleres' => [
                'content' => "Inscripción en línea a los talleres.\nListas de asistencia por encuentro.\nComunicación con las familias.",
                'pending' => false,
            ],
            'eventos' => [
                'content' => "Calendario de eventos y canchas.\nInscripción de equipos.\nResultados y tablas de posiciones.",
                'pending' => false,
            ],
            'diagnostico' => [
                'content' => "Relevar las planillas actuales del hogar.\nDefinir las pantallas principales.\nValidar los datos con el equipo interdisciplinario.",
                'pending' => true,
            ],
            'agenda' => [
                'content' => "Reservar turnos de atención.\nVer la disponibilidad de cada puesto.\nEnviar recordatorios a los socios.",
                'pending' => false,
            ],
            'inventario' => [
                'content' => "Registrar telas, hilos y avíos.\nAlertar cuando el stock llegue al mínimo.\nTrazar los insumos por lote de producción.",
                'pending' => false,
            ],
            'pagos' => [
                'content' => "Registrar cuotas y medios de pago.\nEmitir comprobantes.\nConsultar el historial de pagos por socio.",
                'pending' => false,
            ],
            'seguimiento_hogar' => [
                'content' => "Crear fichas de seguimiento de egresados.\nRegistrar contactos periódicos.\nResguardar la privacidad de los datos.",
                'pending' => false,
            ],
            'donaciones' => [
                'content' => "Registrar donaciones de libros y materiales.\nActualizar el inventario automáticamente.\nGenerar agradecimientos y reportes.",
                'pending' => false,
            ],
            'reservas' => [
                'content' => "Reservar prendas y uniformes por talle.\nControlar la disponibilidad.\nProgramar las entregas.",
                'pending' => false,
            ],
            'membresias' => [
                'content' => "Dar de alta socios y categorías.\nGestionar la renovación anual.\nEmitir una credencial digital.",
                'pending' => true,
            ],
            'fichas' => [
                'content' => "Registrar la historia clínica básica.\nControlar la medicación indicada.\nDocumentar las observaciones del equipo de salud.",
                'pending' => false,
            ],
            'catalogo_coop' => [
                'content' => "Publicar productos con precios y stock.\nPermitir pedidos mayoristas.\nNotificar el estado de cada pedido.",
                'status' => ProjectRequirement::STATUS_DRAFT,
            ],
        ];

        foreach ($requirements as $projectKey => $data) {
            $idea = $this->projects[$projectKey];
            $status = $data['status'] ?? (($data['pending'] ?? false)
                ? ProjectRequirement::STATUS_PENDING
                : ProjectRequirement::STATUS_APPROVED);
            $approved = $status === ProjectRequirement::STATUS_APPROVED;
            $draft = $status === ProjectRequirement::STATUS_DRAFT;

            ProjectRequirement::updateOrCreate(
                ['project_idea_id' => $idea->id],
                [
                    'content' => $data['content'],
                    'status' => $status,
                    'submitted_at' => $draft ? null : now()->subDays($approved ? 50 : 8),
                    'beneficiary_approved_at' => $draft ? null : now()->subDays($approved ? 48 : 6),
                    'beneficiary_approved_by' => $draft ? null : $idea->organizer_id,
                    'professor_approved_at' => $approved ? now()->subDays(47) : null,
                    'professor_approved_by' => $approved ? $this->professor->id : null,
                ],
            );
        }
    }

    private function seedUpdates(): void
    {
        $updates = [
            'club_socios' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 26, 'description' => 'Relevamos los circuitos de alta de socios y cobro de cuotas con la comisión directiva.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 15, 'description' => 'Terminamos el alta de socios, el registro de pagos y el listado con filtros.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_PENDING, 'days' => 3, 'description' => 'Estamos probando la emisión de recibos y la importación de socios existentes.'],
            ],
            'turnos' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 23, 'description' => 'Definimos los tipos de trámite y la disponibilidad de cada operador.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 16, 'description' => 'Implementamos la reserva de turnos y el panel de reprogramación.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 6, 'description' => 'Validamos la reserva, los recordatorios por correo y los permisos de cada rol.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_PENDING, 'days' => 1, 'description' => 'Preparamos el manual de uso y la entrega final para la cooperativa.'],
            ],
            'salas' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 75, 'description' => 'Relevamos las salas disponibles y las reglas de reserva de la biblioteca.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 60, 'description' => 'Desarrollamos el calendario, la reserva y las confirmaciones por correo.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 52, 'description' => 'Probamos reservas simultáneas, cancelaciones y disponibilidad.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 49, 'description' => 'Entregamos el sistema documentado y capacitamos al personal.'],
            ],
            'pedidos' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 90, 'description' => 'Acordamos los estados del pedido y los plazos de producción.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 76, 'description' => 'Implementamos la carga de pedidos y el tablero de producción.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 66, 'description' => 'Probamos pedidos mayoristas, cálculos de entrega y reportes.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 63, 'description' => 'Publicamos el sistema y entregamos la documentación a la cooperativa.'],
            ],
            'seguimiento' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 105, 'description' => 'Relevamos las planillas y las necesidades del equipo interdisciplinario.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 92, 'description' => 'Desarrollamos las fichas, la asistencia y las observaciones.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 80, 'description' => 'Validamos el registro diario y la privacidad de los datos.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 76, 'description' => 'Capacitamos al equipo y dejamos el sistema en producción.'],
            ],
            'acceso' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 58, 'description' => 'Definimos las validaciones de cuota y el registro de visitantes.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 44, 'description' => 'Implementamos el control de acceso y los reportes de uso.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 35, 'description' => 'Probamos la validación de socios y el alta de visitantes.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 31, 'description' => 'Instalamos el sistema en el club y entregamos el manual.'],
            ],
            'prestamos' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 50, 'description' => 'Relevamos el circuito de préstamos, reservas y renovaciones de la biblioteca.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 38, 'description' => 'Desarrollamos el catálogo, las reservas y las notificaciones de vencimiento.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 28, 'description' => 'Probamos disponibilidad, renovaciones y avisos automáticos con socios reales.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 24, 'description' => 'Capacitamos al personal y dejamos el sistema funcionando en la biblioteca.'],
            ],
            'produccion' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 66, 'description' => 'Relevamos las órdenes, los talleres y el consumo de materiales de la cooperativa.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 55, 'description' => 'Implementamos el tablero de producción y el control de materiales por taller.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 45, 'description' => 'Validamos los estados de las órdenes y los reportes de productividad.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 42, 'description' => 'Entregamos el tablero y capacitamos a los responsables de cada taller.'],
            ],
            'talleres' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 82, 'description' => 'Relevamos los talleres, los cupos y la comunicación con las familias.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 70, 'description' => 'Desarrollamos la inscripción en línea y las listas de asistencia.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 60, 'description' => 'Probamos inscripciones, cupos y notificaciones con el equipo del hogar.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 57, 'description' => 'Capacitamos al equipo y dejamos el sistema disponible para las familias.'],
            ],
            'eventos' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 44, 'description' => 'Definimos el calendario de eventos, las canchas y la inscripción de equipos.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 34, 'description' => 'Implementamos el calendario, las inscripciones y las tablas de posiciones.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 24, 'description' => 'Probamos la carga de resultados y la actualización automática de posiciones.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 20, 'description' => 'Publicamos el sistema y entregamos el manual a la comisión del club.'],
            ],
            'diagnostico' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_PENDING, 'days' => 3, 'description' => 'Estamos relevando las planillas actuales y las primeras pantallas del sistema.'],
            ],
            'agenda' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 20, 'description' => 'Relevamos los puestos de atención y la disponibilidad de cada día.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_PENDING, 'days' => 5, 'description' => 'Estamos construyendo la agenda y los recordatorios para los socios.'],
            ],
            'inventario' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 25, 'description' => 'Relevamos los insumos, los lotes y los puntos de control de stock.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_REJECTED, 'days' => 6, 'description' => 'El primer avance del inventario no contemplaba la trazabilidad por lote; lo estamos rehaciendo.'],
            ],
            'pagos' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 30, 'description' => 'Definimos las cuotas, los medios de pago y los comprobantes del club.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 20, 'description' => 'Implementamos el registro de pagos y el historial por socio.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_PENDING, 'days' => 4, 'description' => 'Estamos probando la emisión de comprobantes y la conciliación de pagos.'],
            ],
            'seguimiento_hogar' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 35, 'description' => 'Acordamos las fichas de seguimiento y los contactos periódicos.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 25, 'description' => 'Desarrollamos las fichas y el registro de contactos con los egresados.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_REJECTED, 'days' => 5, 'description' => 'Las pruebas de privacidad detectaron accesos indebidos; ajustamos los permisos.'],
            ],
            'donaciones' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 45, 'description' => 'Relevamos el circuito de donaciones y el inventario de la biblioteca.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 35, 'description' => 'Implementamos el registro de donaciones y la actualización del inventario.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 25, 'description' => 'Validamos el alta de donaciones, los reportes y los agradecimientos.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_PENDING, 'days' => 3, 'description' => 'Estamos preparando la capacitación y el manual de uso para la biblioteca.'],
            ],
            'reservas' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 50, 'description' => 'Definimos los talles, las prendas y las reglas de reserva.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 40, 'description' => 'Implementamos la reserva de indumentaria y el control de disponibilidad.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 30, 'description' => 'Probamos reservas por talle y la programación de entregas.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_REJECTED, 'days' => 4, 'description' => 'La entrega fue devuelta porque faltaban los instructivos de uso para el taller.'],
            ],
            'fichas' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 55, 'description' => 'Relevamos la historia clínica básica y el control de medicación.'],
                ['stage' => ProjectUpdate::STAGE_DEVELOPMENT, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 45, 'description' => 'Desarrollamos las fichas médicas y las observaciones del equipo de salud.'],
                ['stage' => ProjectUpdate::STAGE_TESTING, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 35, 'description' => 'Validamos el acceso restringido y la trazabilidad de las observaciones.'],
                ['stage' => ProjectUpdate::STAGE_DELIVERY, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 25, 'description' => 'Capacitamos al equipo de salud y dejamos el sistema listo para la entrega.'],
            ],
            'catalogo_coop' => [
                ['stage' => ProjectUpdate::STAGE_ANALYSIS, 'status' => ProjectUpdate::STATUS_APPROVED, 'days' => 15, 'description' => 'Definimos las categorías, los precios y los pedidos mayoristas del catálogo.'],
            ],
        ];

        foreach ($updates as $projectKey => $projectUpdates) {
            $assignment = $this->projects[$projectKey]->assignments()->first();

            if ($assignment === null) {
                continue;
            }

            foreach ($projectUpdates as $data) {
                $createdAt = now()->subDays($data['days']);
                $approved = $data['status'] === ProjectUpdate::STATUS_APPROVED;

                $update = ProjectUpdate::create([
                    'assignment_id' => $assignment->id,
                    'project_idea_id' => $assignment->project_idea_id,
                    'student_id' => $assignment->student_id,
                    'description' => $data['description'],
                    'stage' => $data['stage'],
                    'status' => $data['status'],
                    'approved_at' => $approved ? $createdAt->copy()->addDay() : null,
                    'approved_by' => $approved ? $this->professor->id : null,
                ]);

                // create() no permite asignar created_at/updated_at por no
                // estar en $fillable, así que ajustamos las fechas aparte.
                DB::table('project_updates')->where('id', $update->id)->update([
                    'created_at' => $createdAt,
                    'updated_at' => $approved ? $createdAt->copy()->addDay() : $createdAt,
                ]);
            }
        }
    }

    /**
     * Genera repositorio, PDFs e imagen final de un proyecto terminado.
     *
     * @param  array<string, mixed>  $data
     */
    private function seedCompletedDeliverables(ProjectIdea $idea, string $accent): void
    {
        $directory = 'project-deliverables/'.$idea->id;

        $requirements = $directory.'/requerimientos.pdf';
        $tests = $directory.'/pruebas.pdf';
        $finalImage = $directory.'/sistema-final.png';

        Storage::disk('public')->put($requirements, $this->makePdf(
            'Requerimientos · '.$idea->title,
            $idea->description.' Incluye requisitos funcionales, criterios de aceptación y alcance acordado con el beneficiario.',
            $accent,
        ));

        Storage::disk('public')->put($tests, $this->makePdf(
            'Informe de pruebas · '.$idea->title,
            'Se probaron los flujos principales, los permisos por rol, las validaciones y los mensajes de error. Todas las pruebas planificadas resultaron aprobadas.',
            $accent,
        ));

        Storage::disk('public')->put($finalImage, $this->makeImage(
            'Sistema terminado',
            $idea->title,
            $accent,
            1200,
            750,
        ));

        $idea->update([
            'requirements_pdf_path' => $requirements,
            'tests_pdf_path' => $tests,
            'final_image_path' => $finalImage,
        ]);
    }

    private function makeImage(string $heading, string $subheading, string $accent, int $width, int $height): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return $this->fallbackPng();
        }

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, $this->allocateColor($image, '#F8FAFC'));
        imagefilledrectangle($image, 0, 0, $width, (int) ($height * 0.28), $this->allocateColor($image, $accent));

        foreach (['#FFFFFF', '#E2E8F0', '#CBD5E1'] as $index => $hex) {
            $barWidth = (int) ($width * 0.28);
            $x = (int) ($width * 0.08) + $index * ($barWidth + 20);
            imagefilledrectangle($image, $x, (int) ($height * 0.42), $x + $barWidth, (int) ($height * 0.86), $this->allocateColor($image, $hex));
        }

        $font = $this->font();
        if ($font !== null) {
            imagettftext($image, (int) ($width / 32), 0, (int) ($width * 0.06), (int) ($height * 0.16), $this->allocateColor($image, '#FFFFFF'), $font, $heading);
            imagettftext($image, (int) ($width / 52), 0, (int) ($width * 0.06), (int) ($height * 0.22), $this->allocateColor($image, '#FFFFFF'), $font, $subheading);
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return is_string($png) && $png !== '' ? $png : $this->fallbackPng();
    }

    private function makePdf(string $title, string $description, string $accent): string
    {
        [$r, $g, $b] = $this->hexToRgb($accent);
        $content = "q {$r} {$g} {$b} rg 50 790 495 6 re f Q\n";
        $y = 750.0;

        foreach ($this->wrapText($title, 55) as $line) {
            $content .= $this->pdfText($line, 18, true, 50, $y, $accent, 24);
        }

        $y -= 6;

        foreach ($this->wrapText($description, 95) as $line) {
            $content .= $this->pdfText($line, 11, false, 50, $y, '#334155', 16);
        }

        $y -= 12;
        $content .= $this->pdfText('Documento demo de IDEATÓN', 9, false, 50, $y, '#64748B', 14);
        $content .= "BT\n/F1 9 Tf\n0.39 0.45 0.55 rg\n1 0 0 1 50 40 Tm\n("
            .$this->pdfEscape('IDEATÓN')
            .") Tj\nET\n";

        return $this->buildPdf($content);
    }

    private function pdfText(string $text, int $size, bool $bold, int $x, float &$y, string $color, int $lineHeight): string
    {
        [$r, $g, $b] = $this->hexToRgb($color);
        $font = $bold ? 'F2' : 'F1';
        $line = "BT\n{$font} {$size} Tf\n{$r} {$g} {$b} rg\n1 0 0 1 {$x} {$y} Tm\n("
            .$this->pdfEscape($text)
            .") Tj\nET\n";
        $y -= $lineHeight;

        return $line;
    }

    private function buildPdf(string $content): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            6 => '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream',
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, int $maxChars): array
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return explode("\n", wordwrap($text, $maxChars, "\n", true));
    }

    private function pdfEscape(string $text): string
    {
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        if ($encoded === false) {
            $encoded = (string) preg_replace('/[^\x20-\x7E]/', '?', $text);
        }

        $encoded = str_replace('\\', '\\\\', $encoded);
        $encoded = str_replace('(', '\\(', $encoded);
        $encoded = str_replace(')', '\\)', $encoded);

        return $encoded;
    }

    private function font(): ?string
    {
        $paths = [
            'C:/Windows/Fonts/arialbd.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function allocateColor($image, string $hex): int
    {
        [$r, $g, $b] = $this->hexToRgb($hex);

        return imagecolorallocate($image, (int) $r, (int) $g, (int) $b);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private function fallbackPng(): string
    {
        return (string) base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        );
    }
}
