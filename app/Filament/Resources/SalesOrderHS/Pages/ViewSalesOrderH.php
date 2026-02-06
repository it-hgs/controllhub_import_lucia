<?php

namespace App\Filament\Resources\SalesOrderHS\Pages;

use App\Filament\Resources\SalesOrderHS\SalesOrderHResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewSalesOrderH extends ViewRecord
{
    protected static string $resource = SalesOrderHResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }
}
