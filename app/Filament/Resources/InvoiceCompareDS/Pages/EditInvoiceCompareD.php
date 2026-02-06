<?php

namespace App\Filament\Resources\InvoiceCompareDS\Pages;

use App\Filament\Resources\InvoiceCompareDS\InvoiceCompareDResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceCompareD extends EditRecord
{
    protected static string $resource = InvoiceCompareDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
