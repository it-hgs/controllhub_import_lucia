<?php

namespace App\Filament\Resources\SoHeads\Pages;

use App\Filament\Resources\SoHeads\SoHeadResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewSoHead extends ViewRecord
{
    protected static string $resource = SoHeadResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // EditAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load all SKU items for this SO
        $data['so_items'] = \App\Models\SoHead::where('so_number', $data['so_number'])
            ->where('user_id', $data['user_id'])
            ->orderBy('principal_stock_keeping_unit')
            ->get();
        
        return $data;
    }
}
