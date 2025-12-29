<?php

namespace App\Filament\Resources\Historyinvoices\Pages;

use App\Filament\Resources\Historyinvoices\HistoryinvoiceResource;
use Filament\Resources\Pages\ListRecords;

class ListHistoryinvoices extends ListRecords
{
    protected static string $resource = HistoryinvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action - read-only history view
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\Historyinvoices\Widgets\HistoryInvoiceStats::class,
        ];
    }
}
