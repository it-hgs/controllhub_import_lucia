<?php

namespace App\Filament\Exports;

use App\Models\SalesInvoiceDetail;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class SalesInvoiceDetailExporter extends Exporter
{
    protected static ?string $model = SalesInvoiceDetail::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('site_code'),
            ExportColumn::make('invoice_number'),
            ExportColumn::make('type'),
            ExportColumn::make('line_number'),
            ExportColumn::make('distributor_stock_keeping_unit')->label('sku'),
            ExportColumn::make('unit_quantity'),
            ExportColumn::make('unit'),
            ExportColumn::make('eaches_quantity'),
            ExportColumn::make('unit_price'),
            ExportColumn::make('gross_value'),
            ExportColumn::make('discount_percentage'),
            ExportColumn::make('net_value'),
            ExportColumn::make('last_updated_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your sales invoice detail export has completed and ' . Number::format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
