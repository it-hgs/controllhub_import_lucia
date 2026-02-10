<?php

namespace App\Filament\Resources\InvoiceReadyDS\Pages;

use App\Filament\Resources\InvoiceReadyDS\InvoiceReadyDResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewInvoiceReadyD extends ViewRecord
{
    protected static string $resource = InvoiceReadyDResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }
}
