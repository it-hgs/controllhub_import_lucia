<?php

namespace App\Filament\Resources\SalesOrderDS\Pages;

use App\Filament\Resources\SalesOrderDS\SalesOrderDResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListSalesOrderDS extends ListRecords
{
    protected static string $resource = SalesOrderDResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }
}
