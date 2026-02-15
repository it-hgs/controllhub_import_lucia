<?php

namespace App\Filament\Resources\SoRejecteds\Pages;

use App\Filament\Resources\SoRejecteds\SoRejectedResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewSoRejected extends ViewRecord
{
    protected static string $resource = SoRejectedResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }
}
