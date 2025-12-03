<?php

namespace App\Filament\Exports;

use App\Models\SalesInvoiceHead;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class SalesInvoiceHeadExporter extends Exporter
{
    protected static ?string $model = SalesInvoiceHead::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('site_code'),
            ExportColumn::make('invoice_number'),
            ExportColumn::make('sales_order_number'),
            ExportColumn::make('type'),
            ExportColumn::make('van_eod_number'),
            ExportColumn::make('cashbill_number'),

            ExportColumn::make('retailer_code'),
            ExportColumn::make('retailer_name'),
            ExportColumn::make('sales_representative_code'),

            ExportColumn::make('invoice_date'),
            ExportColumn::make('sales_order_date'),
            ExportColumn::make('delivered_date'),
            ExportColumn::make('proof_of_delivery_date'),

            ExportColumn::make('terms'),
            ExportColumn::make('remarks'),
            ExportColumn::make('billing_retailer_code'),
            ExportColumn::make('billing_retailer_name'),

            ExportColumn::make('invoice_discount'),
            ExportColumn::make('invoice_discrepancy'),
            ExportColumn::make('promotional_discount'),
            ExportColumn::make('line_count'),
            ExportColumn::make('net_value'),

            ExportColumn::make('remarks2'),
            ExportColumn::make('customer_purchase_order_number'),
            ExportColumn::make('last_updated_at'),
        ];
    }


    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales invoice head export has completed and ' . Number::format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
