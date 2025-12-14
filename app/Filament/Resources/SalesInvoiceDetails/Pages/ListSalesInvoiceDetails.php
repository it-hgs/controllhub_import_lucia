<?php

namespace App\Filament\Resources\SalesInvoiceDetails\Pages;

use App\Filament\Resources\SalesInvoiceDetails\SalesInvoiceDetailResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSalesInvoiceDetails extends ListRecords
{
    protected static string $resource = SalesInvoiceDetailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\SalesInvoiceDetails\Widgets\ImportDetailProgressWidget::class,
        ];
    }
}
