<?php

namespace App\Filament\Resources\InvoiceReadyDS\Pages;

use App\Filament\Resources\InvoiceReadyDS\InvoiceReadyDResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvoiceReadyDS extends ListRecords
{
    protected static string $resource = InvoiceReadyDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
