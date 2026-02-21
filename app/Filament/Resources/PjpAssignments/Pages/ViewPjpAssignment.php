<?php

namespace App\Filament\Resources\PjpAssignments\Pages;

use App\Filament\Resources\PjpAssignments\PjpAssignmentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPjpAssignment extends ViewRecord
{
    protected static string $resource = PjpAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
