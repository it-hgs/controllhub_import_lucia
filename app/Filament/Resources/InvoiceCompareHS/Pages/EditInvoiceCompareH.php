<?php

namespace App\Filament\Resources\InvoiceCompareHS\Pages;

use App\Filament\Resources\InvoiceCompareHS\InvoiceCompareHResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceCompareH extends EditRecord
{
    protected static string $resource = InvoiceCompareHResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
