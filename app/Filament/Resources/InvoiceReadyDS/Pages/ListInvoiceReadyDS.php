<?php

namespace App\Filament\Resources\InvoiceReadyDS\Pages;

use App\Filament\Resources\InvoiceReadyDS\InvoiceReadyDResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListInvoiceReadyDS extends ListRecords
{
    protected static string $resource = InvoiceReadyDResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
