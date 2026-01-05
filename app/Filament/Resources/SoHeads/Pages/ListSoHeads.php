<?php

namespace App\Filament\Resources\SoHeads\Pages;

use App\Filament\Imports\SoHeadImporter;
use App\Filament\Resources\SoHeads\SoHeadResource;
use App\Filament\Resources\SoHeads\Widgets\SoHeadImportProgressWidget;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListSoHeads extends ListRecords
{
    protected static string $resource = SoHeadResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            
            // CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            SoHeadImportProgressWidget::class,
        ];
    }
}
