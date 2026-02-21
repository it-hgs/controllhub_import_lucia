<?php

namespace App\Filament\Resources\CustomerImports\Pages;

use App\Filament\Resources\CustomerImports\CustomerImportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListCustomerImports extends ListRecords
{
    protected static string $resource = CustomerImportResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
