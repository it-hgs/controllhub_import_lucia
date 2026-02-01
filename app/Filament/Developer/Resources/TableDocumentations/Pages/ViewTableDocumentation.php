<?php

namespace App\Filament\Developer\Resources\TableDocumentations\Pages;

use App\Filament\Developer\Resources\TableDocumentations\TableDocumentationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTableDocumentation extends ViewRecord
{
    protected static string $resource = TableDocumentationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
