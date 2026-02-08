<?php

namespace App\Filament\Resources\InvoiceStagingDS\Pages;

use App\Filament\Resources\InvoiceStagingDS\InvoiceStagingDResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceStagingD extends EditRecord
{
    protected static string $resource = InvoiceStagingDResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // DeleteAction::make(),
            // ForceDeleteAction::make(),
            // RestoreAction::make(),
        ];
    }
}
