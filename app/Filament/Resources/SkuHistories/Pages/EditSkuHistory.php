<?php

namespace App\Filament\Resources\SkuHistories\Pages;

use App\Filament\Resources\SkuHistories\SkuHistoryResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSkuHistory extends EditRecord
{
    protected static string $resource = SkuHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
