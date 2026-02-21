<?php

namespace App\Filament\Resources\PjpAssignments\Pages;

use App\Filament\Resources\PjpAssignments\PjpAssignmentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPjpAssignment extends EditRecord
{
    protected static string $resource = PjpAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
