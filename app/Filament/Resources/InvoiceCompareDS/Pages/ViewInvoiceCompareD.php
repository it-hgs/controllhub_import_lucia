<?php

namespace App\Filament\Resources\InvoiceCompareDS\Pages;

use App\Filament\Resources\InvoiceCompareDS\InvoiceCompareDResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoiceCompareD extends ViewRecord
{
    protected static string $resource = InvoiceCompareDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
