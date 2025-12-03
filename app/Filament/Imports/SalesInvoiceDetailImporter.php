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
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('line_number')
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('distributor_stock_keeping_unit')
                ->label('distributor_stock_keeping_unit')
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('unit_quantity')
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('unit')
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('eaches_quantity')
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('unit_price')
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('gross_value')
                ->numeric()
                ->rules(['nullable', 'numeric']),

            // ===== DISCOUNT PERCENTAGE =====
            ImportColumn::make('discount_percentage')
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('net_value')
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('last_updated_at')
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
        $detail = new SalesInvoiceDetail();
        $userId = $this->options['user_id'] ?? auth()->id();
        \Illuminate\Support\Facades\Log::info('Importing Detail', ['options' => $this->options, 'auth_id' => auth()->id(), 'resolved_user_id' => $userId]);
        $detail->user_id = $userId;

        return $detail;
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
