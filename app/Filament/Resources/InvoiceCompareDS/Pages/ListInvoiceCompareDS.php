<?php

namespace App\Filament\Resources\InvoiceCompareDS\Pages;

use App\Filament\Resources\InvoiceCompareDS\InvoiceCompareDResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListInvoiceCompareDS extends ListRecords
{
    protected static string $resource = InvoiceCompareDResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
