<?php

namespace App\Filament\Exports;

use App\Models\SoInvoiceD;
use App\Models\SoInvoiceH;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class SoInvoiceExporter extends Exporter
{
    protected static ?string $model = SoInvoiceD::class;

    public static function getColumns(): array
    {
        return [
            // Header fields
            ExportColumn::make('so_date')
                ->state(fn (SoInvoiceD $record): string => 
                    $record->header->so_date ? \Carbon\Carbon::parse($record->header->so_date)->format('d/m/Y') : ''
                ),
            ExportColumn::make('so_number')
                ->state(fn (SoInvoiceD $record): string => $record->header->so_number ?? ''),
            ExportColumn::make('retailer_code')
                ->state(fn (SoInvoiceD $record): string => $record->header->retailer_code ?? ''),
            ExportColumn::make('business_name')
                ->state(fn (SoInvoiceD $record): string => $record->header->business_name ?? ''),
            ExportColumn::make('cat1')
                ->state(fn (SoInvoiceD $record): string => $record->header->cat1 ?? ''),
            ExportColumn::make('cat2')
                ->state(fn (SoInvoiceD $record): string => $record->header->cat2 ?? ''),
            ExportColumn::make('route')
                ->state(fn (SoInvoiceD $record): string => $record->header->route ?? ''),
            ExportColumn::make('name')
                ->state(fn (SoInvoiceD $record): string => $record->header->name ?? ''),
            ExportColumn::make('sr_code')
                ->state(fn (SoInvoiceD $record): string => $record->header->sr_code ?? ''),
            ExportColumn::make('sr_name')
                ->state(fn (SoInvoiceD $record): string => $record->header->sr_name ?? ''),
            
            // Detail fields (langsung dari SoInvoiceD)
            ExportColumn::make('product_business_group'),
            ExportColumn::make('principal_stock_keeping_unit')
                ->state(fn (SoInvoiceD $record): string => $record->sku ?? ''),
            ExportColumn::make('description'),
            ExportColumn::make('order_quantity'),
            ExportColumn::make('order_amt'),
            ExportColumn::make('confirmed_quantity'),
            ExportColumn::make('confirmed_amt'),
            ExportColumn::make('picked_quantity'),
            ExportColumn::make('picked_amt'),
            ExportColumn::make('packed_quantity'),
            ExportColumn::make('packed_amt'),
            ExportColumn::make('delivered_quantity'),
            ExportColumn::make('invoice_amt'),
            ExportColumn::make('sales_before_tax_amt'),
            ExportColumn::make('tax_amt'),
            ExportColumn::make('category')
                ->state(fn (SoInvoiceD $record): string => $record->header->category ?? ''),
            ExportColumn::make('invoice_discount'),
            ExportColumn::make('so_status')
                ->state(fn (SoInvoiceD $record): string => $record->header->so_status ?? ''),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export SO Invoice selesai. ' . number_format($export->successful_rows) . ' baris berhasil di-export.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal di-export.';
        }

        return $body;
    }
}
