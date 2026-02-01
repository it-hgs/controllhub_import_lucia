<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Pages;

use App\Filament\Resources\SalesInvoiceHeads\SalesInvoiceHeadResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSalesInvoiceHead extends EditRecord
{
    protected static string $resource = SalesInvoiceHeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            // DeleteAction::make(),
        ];
    }
    protected function afterSave(): void
    {
        $record = $this->getRecord();

        // 1. Validate Retailer
        try {
            $retailer = \App\Models\SqlServer\Retailer::where('code', $record->retailer_code)->first();
        } catch (\Throwable $e) {
            \Filament\Notifications\Notification::make()
                ->title('Gagal koneksi ke SQL Server saat validasi')
                ->body($e->getMessage())
                ->danger()
                ->send()
                ->sendToDatabase(auth()->user());
            return;
        }

        $isRetailerValid = (bool) $retailer;
        $isTermsValid = false;
        $storeType = 'Unknown';

        if ($retailer) {
            // 2. Get store type from accessor
            $storeType = $retailer->store_type;
            $terms = $record->terms;

            // 3. Validate Terms based on store type
            if ($storeType === 'Cash') {
                $isTermsValid = ($terms == 0);
            } elseif ($storeType === 'Credit') {
                // Credit stores can have both cash (0) or credit (>0) terms
                $isTermsValid = true;
            } else {
                $isTermsValid = false;
            }
        }

        $record->update([
            'is_retailer_valid' => $isRetailerValid,
            'is_terms_valid' => $isTermsValid,
        ]);

        if ($isRetailerValid && $isTermsValid) {
            \Filament\Notifications\Notification::make()
                ->title('Data Valid')
                ->body("Data toko ({$storeType}) dan terms berhasil divalidasi ulang.")
                ->success()
                ->send()
                ->sendToDatabase(auth()->user());
        } else {
            $reason = [];
            if (!$isRetailerValid) $reason[] = 'Kode toko tidak ditemukan';
            if (!$isTermsValid) $reason[] = "Terms tidak sesuai tipe toko ({$storeType})";
            
            \Filament\Notifications\Notification::make()
                ->title('Data Masih Invalid')
                ->body(implode('. ', $reason) . '.')
                ->warning()
                ->send()
                ->sendToDatabase(auth()->user());
        }


        $this->dispatch('refreshStats');
    }
}
