<?php

namespace App\Filament\Resources\InvoiceReadyDS\Pages;

use App\Filament\Resources\InvoiceReadyDS\InvoiceReadyDResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceReadyD extends EditRecord
{
    protected static string $resource = InvoiceReadyDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
