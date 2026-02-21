<?php

namespace App\Filament\Resources\CustomerImports\Pages;

use App\Filament\Resources\CustomerImports\CustomerImportResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomerImport extends CreateRecord
{
    protected static string $resource = CustomerImportResource::class;
}
