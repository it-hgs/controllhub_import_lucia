<?php

namespace App\Filament\Resources\InvoiceReadyHS\Pages;

use App\Filament\Resources\InvoiceReadyHS\InvoiceReadyHResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceReadyH extends EditRecord
{
    protected static string $resource = InvoiceReadyHResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
}
