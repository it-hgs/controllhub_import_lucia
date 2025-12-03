<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Pages;

use App\Filament\Resources\SalesInvoiceHeads\SalesInvoiceHeadResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesInvoiceHead extends EditRecord
{
    protected static string $resource = SalesInvoiceHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
