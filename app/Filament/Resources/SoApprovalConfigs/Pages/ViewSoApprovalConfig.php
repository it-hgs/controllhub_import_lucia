<?php

namespace App\Filament\Resources\SoApprovalConfigs\Pages;

use App\Filament\Resources\SoApprovalConfigs\SoApprovalConfigResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSoApprovalConfig extends ViewRecord
{
    protected static string $resource = SoApprovalConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
