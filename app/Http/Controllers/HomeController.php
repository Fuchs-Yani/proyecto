<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\ProjectIdea;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Portada pública con los proyectos terminados y estadísticas reales.
     */
    public function __invoke(): View
    {
        $stats = [
            'completed' => [
                'label' => 'Proyectos terminados',
                'value' => ProjectIdea::where('status', 'completed')->count(),
            ],
            'in_development' => [
                'label' => 'Proyectos en curso',
                'value' => ProjectIdea::where('status', 'in_development')->count(),
            ],
            'ideas' => [
                'label' => 'Ideas publicadas',
                'value' => ProjectIdea::count(),
            ],
            'students' => [
                'label' => 'Estudiantes registrados',
                'value' => $this->countUsersWithRole('student'),
            ],
            'beneficiaries' => [
                'label' => 'Beneficiarios registrados',
                'value' => $this->countUsersWithRole('beneficiario'),
            ],
            'applications' => [
                'label' => 'Postulaciones recibidas',
                'value' => Assignment::count(),
            ],
        ];

        $finished = ProjectIdea::query()
            ->where('status', 'completed')
            ->with('organizer')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        return view('welcome', compact('stats', 'finished'));
    }

    /**
     * Cuenta usuarios por rol sin fallar cuando el rol todavía no existe
     * (por ejemplo, antes de ejecutar los seeders en una base nueva).
     */
    private function countUsersWithRole(string $role): int
    {
        return User::query()
            ->whereHas('roles', fn (Builder $query) => $query->where('name', $role))
            ->count();
    }
}
