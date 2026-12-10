<?php

namespace App\Http\Controllers;

use App\Models\ProjectDeliverySetting;
use App\Models\ProjectIdea;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompletedProjectController extends Controller
{
    /**
     * GET /proyectos-terminados
     * Galería pública con los proyectos que finalizaron correctamente.
     */
    public function index(Request $request): View
    {
        $projects = ProjectIdea::query()
            ->where('status', 'completed')
            ->with(['organizer', 'tags', 'assignments.student'])
            ->search($request->query('search'))
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('completed.index', compact('projects'));
    }

    /**
     * GET /proyectos-terminados/{projectIdea}
     * Detalle consolidado con imagen inline y PDFs embebidos.
     */
    public function show(ProjectIdea $projectIdea): View
    {
        abort_unless($projectIdea->status === 'completed', 404);

        $projectIdea->load([
            'organizer',
            'tags',
            'assignments.student',
            'updates.student',
            'updates.approver',
        ]);

        $team = $projectIdea->teamMembers();
        $deliverables = $projectIdea->deliverableUrls();
        $deliverySettings = ProjectDeliverySetting::current();

        return view('completed.show', compact('projectIdea', 'team', 'deliverables', 'deliverySettings'));
    }
}
