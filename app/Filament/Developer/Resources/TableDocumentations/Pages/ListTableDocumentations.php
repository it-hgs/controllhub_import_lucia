<?php

namespace App\Filament\Developer\Resources\TableDocumentations\Pages;

use App\Filament\Developer\Resources\TableDocumentations\TableDocumentationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTableDocumentations extends ListRecords
{
    protected static string $resource = TableDocumentationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
