<?php

namespace App\Filament\Imports;

use App\Models\SalesInvoiceHead;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

/**
 * Importer khusus untuk testing Cek Net Value
 * Selalu create baru (tidak upsert), untuk memungkinkan import invoice yang sama
 */
class CekNetValueImporter extends Importer
{
    protected static ?string $model = SalesInvoiceHead::class;
    
    protected ?string $importBatch = null;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('site_code')
                ->requiredMapping()
                ->rules(['required', 'max:50']),

            ImportColumn::make('invoice_number')
                ->requiredMapping()
                ->rules(['required', 'max:100']),

            ImportColumn::make('sales_order_number')
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('type')
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('retailer_code')
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('retailer_name')
                ->rules(['nullable', 'max:255']),

            ImportColumn::make('invoice_date')
                ->rules(['nullable', 'date']),

            ImportColumn::make('terms')
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('net_value')
                ->numeric()
                ->requiredMapping()
                ->rules(['required', 'numeric']),

            ImportColumn::make('remarks'),
        ];
    }

    /**
     * Selalu buat record baru untuk testing
     * Tidak pakai firstOrNew, langsung new
     */
    public function resolveRecord(): SalesInvoiceHead
    {
        $userId = $this->options['user_id'] ?? auth()->id();

        // Selalu buat baru untuk testing
        $head = new SalesInvoiceHead();
        $head->user_id = $userId;
        
        return $head;
    }

    /**
     * Mutasi data sebelum disimpan
     */
    public function mutateRecordData(array $data): array
    {
        $userId = $this->options['user_id'] ?? auth()->id();
        
        $data['user_id'] = $userId;
        $data['upload_status'] = 'pending';
        
        // Set default values jika kosong
        $data['invoice_date'] = $data['invoice_date'] ?? now()->toDateString();

        return $data;
    }

    /**
     * Set import_batch sebelum record disimpan
     */
    protected function beforeSave(): void
    {
        $siteCode = strtoupper($this->data['site_code'] ?? 'UNKNOWN');
        $batchTimestamp = $this->options['import_batch'] ?? now()->format('Ymd-His');
        $this->record->import_batch = $siteCode . '-' . $batchTimestamp;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import untuk cek net value selesai: ' . Number::format($import->successful_rows) . ' baris berhasil diimport.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}
