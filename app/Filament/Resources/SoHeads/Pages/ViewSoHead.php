<?php

namespace App\Filament\Resources\SoHeads\Pages;

use App\Filament\Resources\SoHeads\SoHeadResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSoHead extends ViewRecord
{
    protected static string $resource = SoHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
