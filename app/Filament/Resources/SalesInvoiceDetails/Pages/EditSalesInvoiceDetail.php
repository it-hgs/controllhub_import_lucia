<?php

namespace App\Filament\Resources\SalesInvoiceDetails\Pages;

use App\Filament\Resources\SalesInvoiceDetails\SalesInvoiceDetailResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesInvoiceDetail extends EditRecord
{
    protected static string $resource = SalesInvoiceDetailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
