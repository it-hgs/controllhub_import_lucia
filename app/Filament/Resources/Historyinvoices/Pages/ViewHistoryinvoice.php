<?php

namespace App\Filament\Resources\Historyinvoices\Pages;

use App\Filament\Resources\Historyinvoices\HistoryinvoiceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewHistoryinvoice extends ViewRecord
{
    protected static string $resource = HistoryinvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
