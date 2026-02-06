<?php

namespace App\Filament\Resources\InvoiceCompareHS\Pages;

use App\Filament\Resources\InvoiceCompareHS\InvoiceCompareHResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewInvoiceCompareH extends ViewRecord
{
    protected static string $resource = InvoiceCompareHResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }
}
