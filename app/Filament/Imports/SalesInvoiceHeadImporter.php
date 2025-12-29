<?php

namespace App\Filament\Imports;

use App\Models\SalesInvoiceHead;
use App\Models\SqlServer\Retailer;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Number;

class SalesInvoiceHeadImporter extends Importer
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
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('type')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('van_eod_number')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('cashbill_number')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            // RETAILER CODE – sekarang TANPA Rule::exists
            ImportColumn::make('retailer_code')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('retailer_name')
                ->requiredMapping()
                ->rules(['nullable', 'max:255']),

            ImportColumn::make('sales_representative_code')
                ->label('sales_rep_code')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('invoice_date')
                ->requiredMapping()
                ->rules(['nullable', 'date']),

            ImportColumn::make('sales_order_date')
                ->requiredMapping()
                ->rules(['nullable', 'date']),

            ImportColumn::make('delivered_date')
                ->requiredMapping()
                ->rules(['nullable', 'date']),

            ImportColumn::make('proof_of_delivery_date')
                ->requiredMapping()
                ->rules(['nullable', 'date']),

            ImportColumn::make('terms')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('remarks')
                ->requiredMapping(),

            ImportColumn::make('billing_retailer_code')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('billing_retailer_name')
                ->requiredMapping()
                ->rules(['nullable', 'max:255']),

            ImportColumn::make('invoice_discount')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('invoice_discrepancy')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('promotional_discount')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('line_count')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('net_value')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('remarks2')
                ->requiredMapping(),

            ImportColumn::make('customer_purchase_order_number')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('last_updated_at')
                ->requiredMapping()
                ->rules(['nullable', 'date']),
        ];
    }

    /**
     * Upsert per invoice_number
     */
    public function resolveRecord(): SalesInvoiceHead
    {
        $userId = $this->options['user_id'] ?? auth()->id();

        $head = SalesInvoiceHead::withTrashed()->firstOrNew([
            'invoice_number' => $this->data['invoice_number'] ?? null,
            'user_id' => $userId,
        ]);

        if ($head->trashed()) {
            $head->restore();
        }
        
        // Ensure user_id is set if it was new
        if (! $head->user_id && $userId) {
             $head->user_id = $userId;
        }

        return $head;
    }

    /**
     * Mutasi data sebelum disimpan ke Postgres:
     * - cek retailer_code ke SQL Server
     * - kalau tidak ada, tulis pesan di upload_message
     */
    public function mutateRecordData(array $data): array
    {
        // default upload status
        $data['upload_status'] = 'pending';
        
        $userId = $this->options['user_id'] ?? auth()->id();
        \Illuminate\Support\Facades\Log::info('Importing Head', ['options' => $this->options, 'auth_id' => auth()->id(), 'resolved_user_id' => $userId]);
        
        $data['user_id'] = $userId;

        // cek retailer_code
        if (! empty($data['retailer_code'])) {
            try {
                $exists = DB::connection('sqlsrv_tgu')
                    ->table('tgu_ms_retailer')
                    ->where('code', $data['retailer_code'])
                    ->exists();

                if (! $exists) {
                    $data['upload_message'] = "Retailer code {$data['retailer_code']} tidak ditemukan di SQL Server.";
                }
            } catch (\Throwable $e) {
                // If SQL Server is down, don't crash the import, just log warning
                $data['upload_message'] = "Warning: Gagal cek Retailer ke SQL Server (" . $e->getMessage() . ")";
            }
        }

        return $data;
    }

    /**
     * Set import_batch sebelum record disimpan
     */
    protected function beforeSave(): void
    {
        $siteCode = strtoupper($this->data['site_code'] ?? 'UNKNOWN');
        $batchTimestamp = $this->options['import_batch'] ?? now()->format('Ymd-His');
        $batchId = $siteCode . '-' . $batchTimestamp;
        
        \Illuminate\Support\Facades\Log::info('beforeSave called', [
            'site_code' => $siteCode,
            'batch_timestamp' => $batchTimestamp,
            'batch_id' => $batchId,
            'options' => $this->options,
        ]);
        
        $this->record->import_batch = $batchId;
    }


    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Your sales invoice head import has completed and ' . Number::format($import->successful_rows) . ' ' . str('row')->plural($import->successful_rows) . ' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to import.';
        }

        return $body;
    }
}
