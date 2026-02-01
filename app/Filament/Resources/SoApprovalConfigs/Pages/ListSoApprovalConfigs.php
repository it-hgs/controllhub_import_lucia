<?php

namespace App\Filament\Resources\SoApprovalConfigs\Pages;

use App\Filament\Resources\SoApprovalConfigs\SoApprovalConfigResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSoApprovalConfigs extends ListRecords
{
    protected static string $resource = SoApprovalConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
