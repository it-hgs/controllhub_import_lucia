<?php

namespace App\Filament\Resources\SoInvoices\Pages;

use App\Filament\Resources\SoInvoices\SoInvoiceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewSoInvoice extends ViewRecord
{
    protected static string $resource = SoInvoiceResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
