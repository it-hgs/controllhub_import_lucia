<?php

namespace App\Filament\Resources\CustomerImports\Pages;

use App\Filament\Resources\CustomerImports\CustomerImportResource;
use Filament\Support\Enums\Width;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCustomerImport extends ViewRecord
{
    protected static string $resource = CustomerImportResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
