<?php

namespace App\Filament\Resources\SoInvoices\Pages;

use App\Filament\Resources\SoInvoices\SoInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListSoInvoices extends ListRecords
{
    protected static string $resource = SoInvoiceResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            
        ];
    }
}
