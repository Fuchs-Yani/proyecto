<?php

namespace App\Http\Controllers;

use App\Models\ProjectDeliverySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectDeliverySettingsController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->hasAnyRole(['profesor', 'admin']), 403);

        return view('professor.delivery-settings', [
            'settings' => ProjectDeliverySetting::current(),
            'requirements' => ProjectDeliverySetting::REQUIREMENTS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['profesor', 'admin']), 403);

        $settings = ProjectDeliverySetting::current();
        $settings->fill(collect(array_keys(ProjectDeliverySetting::REQUIREMENTS))
            ->mapWithKeys(fn (string $key): array => [$key => $request->boolean($key)])
            ->all())
            ->save();

        return to_route('professor.delivery-settings.edit')
            ->with('status', 'Los requisitos de entrega se guardaron correctamente.');
    }
}
