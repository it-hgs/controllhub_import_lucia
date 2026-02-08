<?php

namespace App\Filament\Resources\InvoiceStagingHS\Pages;

use App\Filament\Resources\InvoiceStagingHS\InvoiceStagingHResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceStagingH extends EditRecord
{
    protected static string $resource = InvoiceStagingHResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // ViewAction::make(),
            // DeleteAction::make(),
            // ForceDeleteAction::make(),
            // RestoreAction::make(),
        ];
    }
}
