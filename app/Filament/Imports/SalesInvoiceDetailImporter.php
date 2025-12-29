<?php

namespace App\Filament\Imports;

use App\Models\SalesInvoiceDetail;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

class SalesInvoiceDetailImporter extends Importer
{
    protected static ?string $model = SalesInvoiceDetail::class;
    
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

            ImportColumn::make('type')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('line_number')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('distributor_stock_keeping_unit')
                ->requiredMapping()
                ->label('distributor_stock_keeping_unit')
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('unit_quantity')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('unit')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('eaches_quantity')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('unit_price')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('gross_value')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            // ===== DISCOUNT PERCENTAGE =====
            ImportColumn::make('discount_percentage')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('net_value')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('last_updated_at')
                ->requiredMapping()
                ->castStateUsing(function (?string $state) {
                    if ($state === null || trim($state) === '') {
                        return null;
                    }

                    try {
                        // format di CSV: 11/26/2025 22:51
                        return Carbon::parse($state)->toDateTimeString();
                    } catch (\Throwable $e) {
                        return null;
                    }
                }),
        ];
    }


    public function resolveRecord(): SalesInvoiceDetail
    {
        // Detail doesn't have unique key itself usually (except ID), 
        // but we want to ensure it's linked to correct user context if any logic needs it.
        $detail = new SalesInvoiceDetail();
        
        $userId = $this->options['user_id'] ?? auth()->id();
        
        $detail->user_id = $userId;

        return $detail;
    }

    public function mutateRecordData(array $data): array
    {
        $userId = $this->options['user_id'] ?? auth()->id();
        $data['user_id'] = $userId;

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
        $body = 'Your sales invoice detail import has completed and ' . Number::format($import->successful_rows) . ' ' . str('row')->plural($import->successful_rows) . ' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to import.';
        }

        return $body;
    }
}
