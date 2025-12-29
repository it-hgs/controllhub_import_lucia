<?php

namespace App\Filament\Exports;

use App\Models\SalesInvoiceHead;
use App\Models\SqlServer\SqlServerSalesInvoiceHead;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CekNetValueExporter extends Exporter
{
    protected static ?string $model = SalesInvoiceHead::class;

    // Cache untuk SQL Server data
    private static ?array $sqlServerCache = null;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('site_code')
                ->label('Site Code'),

            ExportColumn::make('invoice_number')
                ->label('Invoice Number'),

            ExportColumn::make('invoice_date')
                ->label('Tanggal Invoice'),

            ExportColumn::make('retailer_code')
                ->label('Kode Toko'),

            ExportColumn::make('retailer_name')
                ->label('Nama Toko'),

            ExportColumn::make('net_value')
                ->label('Net Value (CSV)'),

            ExportColumn::make('sql_net_value')
                ->label('Net Value (SQL Server)')
                ->state(function (SalesInvoiceHead $record): ?float {
                    return self::getSqlServerNetValue($record->invoice_number);
                }),

            ExportColumn::make('difference')
                ->label('Selisih')
                ->state(function (SalesInvoiceHead $record): string {
                    $sqlValue = self::getSqlServerNetValue($record->invoice_number);
                    if ($sqlValue === null) return 'N/A';
                    $diff = (float)$record->net_value - (float)$sqlValue;
                    return number_format($diff, 2);
                }),

            ExportColumn::make('status')
                ->label('Status')
                ->state(function (SalesInvoiceHead $record): string {
                    $sqlValue = self::getSqlServerNetValue($record->invoice_number);
                    if ($sqlValue === null) {
                        return 'Belum di SQL Server';
                    }
                    $match = abs((float)$record->net_value - (float)$sqlValue) < 0.01;
                    return $match ? 'SESUAI' : 'TIDAK SESUAI';
                }),

            ExportColumn::make('upload_status')
                ->label('Upload Status'),
        ];
    }

    public static function modifyQuery(Builder $query): Builder
    {
        return $query->where('user_id', Auth::id())
            ->orderBy('site_code', 'asc')
            ->orderBy('invoice_date', 'desc');
    }

    /**
     * Get net_value from SQL Server with caching
     */
    private static function getSqlServerNetValue(?string $invoiceNumber): ?float
    {
        if (empty($invoiceNumber)) {
            return null;
        }

        if (self::$sqlServerCache === null) {
            self::loadSqlServerCache();
        }

        return self::$sqlServerCache[$invoiceNumber] ?? null;
    }

    /**
     * Load SQL Server data into cache
     */
    private static function loadSqlServerCache(): void
    {
        try {
            self::$sqlServerCache = Cache::remember('sql_server_net_value_export', 60, function () {
                $invoiceNumbers = SalesInvoiceHead::where('user_id', Auth::id())
                    ->pluck('invoice_number')
                    ->toArray();

                if (empty($invoiceNumbers)) {
                    return [];
                }

                return SqlServerSalesInvoiceHead::whereIn('invoice_number', $invoiceNumbers)
                    ->pluck('net_value', 'invoice_number')
                    ->map(fn ($v) => (float) $v)
                    ->toArray();
            });
        } catch (\Throwable $e) {
            self::$sqlServerCache = [];
        }
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Export laporan perbandingan net value selesai dengan ' . number_format($export->successful_rows) . ' baris.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}
