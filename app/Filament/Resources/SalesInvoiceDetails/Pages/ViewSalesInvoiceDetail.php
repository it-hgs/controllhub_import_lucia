<?php

namespace App\Filament\Resources\SalesInvoiceDetails\Pages;

use App\Filament\Resources\SalesInvoiceDetails\SalesInvoiceDetailResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSalesInvoiceDetail extends ViewRecord
{
    protected static string $resource = SalesInvoiceDetailResource::class;

    protected function getHeaderActions(): array
    {
        return [
             \Filament\Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(fn () => SalesInvoiceDetailResource::getUrl('index')),
            // EditAction::make(),
        ];
    }
}
