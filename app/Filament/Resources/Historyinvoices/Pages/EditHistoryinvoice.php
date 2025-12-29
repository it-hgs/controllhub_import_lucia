<?php

namespace App\Filament\Resources\Historyinvoices\Pages;

use App\Filament\Resources\Historyinvoices\HistoryinvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditHistoryinvoice extends EditRecord
{
    protected static string $resource = HistoryinvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
