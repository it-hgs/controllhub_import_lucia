<?php

namespace App\Filament\Resources\Retailers\Pages;

use App\Filament\Resources\Retailers\RetailerResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateRetailer extends CreateRecord
{
    protected static string $resource = RetailerResource::class;

    protected function getRedirectUrl(): string
    {
        return RetailerResource::getUrl('view', ['record' => $this->record]);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Customer Berhasil Ditambahkan')
            ->body("Customer {$this->record->business_name} berhasil ditambahkan.");
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['credit_limit'] = (float) ($data['credit_limit'] ?? 0);
        $data['special_retail'] = (int) ($data['special_retail'] ?? 0);
        $data['rec_status'] = 'A';
        $data['rec_usercreated'] = auth()->user()->name ?? 'SYSTEM';
        $data['rec_datecreated'] = now();
        
        return $data;
    }
}
