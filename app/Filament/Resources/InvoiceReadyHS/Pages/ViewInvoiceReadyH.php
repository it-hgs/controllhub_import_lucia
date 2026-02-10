<?php

namespace App\Filament\Resources\InvoiceReadyHS\Pages;

use App\Filament\Resources\InvoiceReadyHS\InvoiceReadyHResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewInvoiceReadyH extends ViewRecord
{
    protected static string $resource = InvoiceReadyHResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }
}
