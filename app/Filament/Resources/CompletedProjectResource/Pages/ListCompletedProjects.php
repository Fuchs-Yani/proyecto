<?php

namespace App\Filament\Resources\CompletedProjectResource\Pages;

use App\Filament\Resources\CompletedProjectResource;
use Filament\Resources\Pages\ListRecords;

class ListCompletedProjects extends ListRecords
{
    protected static string $resource = CompletedProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
