<?php

namespace App\Filament\Resources\SoHeads\Pages;

use App\Filament\Resources\SoHeads\SoHeadResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSoHead extends EditRecord
{
    protected static string $resource = SoHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
