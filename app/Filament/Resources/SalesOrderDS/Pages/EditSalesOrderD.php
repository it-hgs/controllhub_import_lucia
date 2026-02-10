<?php

namespace App\Filament\Resources\SalesOrderDS\Pages;

use App\Filament\Resources\SalesOrderDS\SalesOrderDResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesOrderD extends EditRecord
{
    protected static string $resource = SalesOrderDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
