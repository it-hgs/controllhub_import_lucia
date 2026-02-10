<?php

namespace App\Filament\Resources\SalesOrderDS\Pages;

use App\Filament\Resources\SalesOrderDS\SalesOrderDResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewSalesOrderD extends ViewRecord
{
    protected static string $resource = SalesOrderDResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }
}
