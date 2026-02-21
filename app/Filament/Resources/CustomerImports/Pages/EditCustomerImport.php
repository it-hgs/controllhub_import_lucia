<?php

namespace App\Filament\Resources\CustomerImports\Pages;

use App\Filament\Resources\CustomerImports\CustomerImportResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomerImport extends EditRecord
{
    protected static string $resource = CustomerImportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
