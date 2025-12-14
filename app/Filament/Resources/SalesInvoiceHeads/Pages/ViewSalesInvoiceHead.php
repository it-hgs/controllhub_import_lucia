<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Pages;

use App\Filament\Resources\SalesInvoiceHeads\SalesInvoiceHeadResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSalesInvoiceHead extends ViewRecord
{
    protected static string $resource = SalesInvoiceHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('back')
                ->label('Kembali')
                ->color('gray')
                ->url(fn () => SalesInvoiceHeadResource::getUrl('index')),
            // EditAction::make(),
        ];
    }
}
