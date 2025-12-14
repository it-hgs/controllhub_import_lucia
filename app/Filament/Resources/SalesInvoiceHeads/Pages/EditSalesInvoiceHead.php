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

        if ($retailer) {
            // 2. Validate Terms
            $attr = trim((string) $retailer->sales_attribute);
            $normalizedAttr = strtolower($attr);
            $terms = $record->terms;

            if (in_array($normalizedAttr, ['cash', 'tunai', '0'])) {
                $isTermsValid = ($terms == 0);
            } elseif (in_array($normalizedAttr, ['credit', 'kredit', 'tempo']) || in_array($normalizedAttr, array_map('strval', range(1, 12)))) {
                $isTermsValid = ($terms != 0);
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
                ->body('Data toko dan terms berhasil divalidasi ulang.')
                ->success()
                ->send()
                ->sendToDatabase(auth()->user());
        } else {
            \Filament\Notifications\Notification::make()
                ->title('Data Masih Invalid')
                ->body('Cek kembali kode toko atau terms.')
                ->warning()
                ->send()
                ->sendToDatabase(auth()->user());
        }

        $this->dispatch('refreshStats');
    }
}
