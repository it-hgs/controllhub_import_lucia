<?php

namespace App\Filament\Resources\SoRejecteds\Pages;

use App\Filament\Resources\SoRejecteds\SoRejectedResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSoRejected extends EditRecord
{
    protected static string $resource = SoRejectedResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
