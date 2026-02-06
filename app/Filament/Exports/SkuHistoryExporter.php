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
                ->label('Date')
                ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('d/m/Y') : '-'),
            ExportColumn::make('inv_out_code')
                ->label('Inv Out Code'),
            ExportColumn::make('BKB_code')
                ->label('BKB Code'),
            ExportColumn::make('pl_dispaching_h')
                ->label('Picking List Code'),
            ExportColumn::make('Dpcth_code_h')
                ->label('Dispatch Code'),
            ExportColumn::make('Dpcth_SO')
                ->label('SO Number'),
            ExportColumn::make('invoice_number')
                ->label('Invoice Number'),
            ExportColumn::make('distributor_stock_keeping_unit')
                ->label('SKU'),
            ExportColumn::make('SKU_description')
                ->label('Description'),
            ExportColumn::make('unit_quantity')
                ->label('Qty')
                ->formatStateUsing(fn ($state) => $state ? number_format($state, 2) : '0'),
            ExportColumn::make('unit')
                ->label('Unit'),
            ExportColumn::make('unit_price_invoice')
                ->label('Harga Jual/Unit (Invoice)')
                ->formatStateUsing(fn ($state) => $state ? number_format($state, 2, '.', '') : '0'),
            ExportColumn::make('harga_beli_pcs')
                ->label('Harga Beli/Unit (Master)')
                ->formatStateUsing(fn ($state) => $state ? number_format($state, 2, '.', '') : '0'),
            ExportColumn::make('net_value')
                ->label('Total Jual (Invoice)')
                ->formatStateUsing(fn ($state) => $state ? number_format($state, 2, '.', '') : '0'),
            ExportColumn::make('total_harga_beli')
                ->label('Total Beli (Master)')
                ->formatStateUsing(fn ($state) => $state ? number_format($state, 2, '.', '') : '0'),
            ExportColumn::make('margin')
                ->label('Margin %')
                ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 2) : '-'),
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
