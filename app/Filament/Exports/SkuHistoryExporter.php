<?php

namespace App\Filament\Exports;

use App\Models\Sqlserver\SkuHistory;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SkuHistoryExporter extends Exporter
{
    protected static ?string $model = SkuHistory::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('rec_dateupdate')
                ->label('Date'),
            ExportColumn::make('inv_out_code')
                ->label('Inv Out Code'),
            ExportColumn::make('BKB_code')
                ->label('BKB Code'),
            ExportColumn::make('Dpcth_code_h')
                ->label('Dispatch Code'),
            ExportColumn::make('invoice_number')
                ->label('Invoice Number'),
            ExportColumn::make('distributor_stock_keeping_unit')
                ->label('SKU'),
            ExportColumn::make('SKU_description')
                ->label('Description'),
            ExportColumn::make('unit_quantity')
                ->label('Qty'),
            ExportColumn::make('unit')
                ->label('Unit'),
            ExportColumn::make('unit_price_invoice')
                ->label('Unit Price (Invoice)')
                ->formatStateUsing(fn ($state) => number_format($state ?? 0, 2)),
            ExportColumn::make('harga_beli_pcs')
                ->label('Harga Beli/Pcs (Master)')
                ->formatStateUsing(fn ($state) => number_format($state ?? 0, 2)),
            ExportColumn::make('net_value')
                ->label('Net Value (Total Jual)')
                ->formatStateUsing(fn ($state) => number_format($state ?? 0, 2)),
            ExportColumn::make('total_harga_beli')
                ->label('Total Harga Beli')
                ->formatStateUsing(fn ($state) => number_format($state ?? 0, 2)),
            ExportColumn::make('margin')
                ->label('Margin %')
                ->formatStateUsing(fn ($state) => $state ? number_format($state, 2) . '%' : '-'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export SKU History selesai! ' . number_format($export->successful_rows) . ' baris berhasil di-export.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}
