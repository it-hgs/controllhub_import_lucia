<?php

namespace App\Filament\Developer\Resources\TableDocumentations\Pages;

use App\Filament\Developer\Resources\TableDocumentations\TableDocumentationResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditTableDocumentation extends EditRecord
{
    protected static string $resource = TableDocumentationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
