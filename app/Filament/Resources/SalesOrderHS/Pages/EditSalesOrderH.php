<?php

namespace App\Filament\Resources\SalesOrderHS\Pages;

use App\Filament\Resources\SalesOrderHS\SalesOrderHResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesOrderH extends EditRecord
{
    protected static string $resource = SalesOrderHResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
