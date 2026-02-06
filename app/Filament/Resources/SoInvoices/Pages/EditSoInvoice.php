<?php

namespace App\Filament\Resources\SoInvoices\Pages;

use App\Filament\Resources\SoInvoices\SoInvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSoInvoice extends EditRecord
{
    protected static string $resource = SoInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
