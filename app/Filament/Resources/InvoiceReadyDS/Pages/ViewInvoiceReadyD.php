<?php

namespace App\Filament\Resources\InvoiceReadyDS\Pages;

use App\Filament\Resources\InvoiceReadyDS\InvoiceReadyDResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoiceReadyD extends ViewRecord
{
    protected static string $resource = InvoiceReadyDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
