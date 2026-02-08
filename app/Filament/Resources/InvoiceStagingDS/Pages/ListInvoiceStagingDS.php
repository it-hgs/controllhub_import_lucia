<?php

namespace App\Filament\Resources\InvoiceStagingDS\Pages;

use App\Filament\Resources\InvoiceStagingDS\InvoiceStagingDResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvoiceStagingDS extends ListRecords
{
    protected static string $resource = InvoiceStagingDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
