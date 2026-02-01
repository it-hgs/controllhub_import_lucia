<?php

namespace App\Filament\Resources\SoApprovalConfigs\Pages;

use App\Filament\Resources\SoApprovalConfigs\SoApprovalConfigResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSoApprovalConfig extends EditRecord
{
    protected static string $resource = SoApprovalConfigResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
