<?php

namespace App\Filament\Resources\Retailers\Pages;

use App\Filament\Resources\Retailers\RetailerResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditRetailer extends EditRecord
{
    protected static string $resource = RetailerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn () => auth()->user()->is_admin ?? false),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return RetailerResource::getUrl('view', ['record' => $this->record]);
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Customer Berhasil Diupdate')
            ->body("Data customer {$this->record->business_name} telah diperbarui.");
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['credit_limit'] = (float) ($data['credit_limit'] ?? 0);
        $data['special_retail'] = (int) ($data['special_retail'] ?? 0);
        $data['rec_userupdate'] = auth()->user()->name ?? 'SYSTEM';
        $data['rec_dateupdate'] = now();
        
        return $data;
    }
}
