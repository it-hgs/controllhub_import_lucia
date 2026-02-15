<?php

namespace App\Filament\Resources\InvoiceReadyHS\Pages;

use App\Filament\Resources\InvoiceReadyHS\InvoiceReadyHResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Filament\Actions\Action;

class ListInvoiceReadyHS extends ListRecords
{
    protected static string $resource = InvoiceReadyHResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tutorial')
                ->label('Panduan')
                ->icon('heroicon-o-academic-cap')
                ->color('info')
                ->url(route('filament.admin.pages.tutorial-import')),
            // CreateAction::make(),
        ];
    }
}
