<?php

namespace App\Filament\Widgets;

use App\Models\InvoiceReadyH;
use App\Models\VendorSalesOrderDRejected;
use App\Models\VendorSalesOrderH;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class VendorSoStatsWidget extends BaseWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $userId = Auth::id();

        // SO di-import (milik user ini)
        $totalImported = VendorSalesOrderH::where('user_id', $userId)->count();
        $totalImportedValue = VendorSalesOrderH::where('user_id', $userId)->sum('net_value');

        // SO yang sudah masuk ke Invoice Ready (Draft Siap Kirim)
        $totalReady = InvoiceReadyH::whereIn('vendor_so_code', function ($q) use ($userId) {
            $q->select('sales_order_number')
                ->from('vendor_sales_order_h')
                ->where('user_id', $userId);
        })->count();
        $totalReadyValue = InvoiceReadyH::whereIn('vendor_so_code', function ($q) use ($userId) {
            $q->select('sales_order_number')
                ->from('vendor_sales_order_h')
                ->where('user_id', $userId);
        })->sum('net_value');

        // SO yang sudah terkirim ke RCM
        $totalSent = InvoiceReadyH::where('status', 'sent')
            ->whereIn('vendor_so_code', function ($q) use ($userId) {
                $q->select('sales_order_number')
                    ->from('vendor_sales_order_h')
                    ->where('user_id', $userId);
            })->count();
        $totalSentValue = InvoiceReadyH::where('status', 'sent')
            ->whereIn('vendor_so_code', function ($q) use ($userId) {
                $q->select('sales_order_number')
                    ->from('vendor_sales_order_h')
                    ->where('user_id', $userId);
            })->sum('net_value');

        // SO Pending (belum generate)
        $totalPending = VendorSalesOrderH::where('user_id', $userId)
            ->where('invoice_status', 'PENDING')
            ->count();

        // SO yang lolos validasi (aman dikirim)
        $totalClean = VendorSalesOrderH::where('user_id', $userId)
            ->whereNotNull('rec_areacode')
            ->whereNotNull('validated_at')
            ->where('invoice_status', 'PENDING')
            ->where(fn ($q) => $q->where('is_retailer_valid', '!=', false)->orWhereNull('is_retailer_valid'))
            ->where(fn ($q) => $q->where('is_sku_valid', '!=', false)->orWhereNull('is_sku_valid'))
            ->where(fn ($q) => $q->where('is_stock_sufficient', '!=', false)->orWhereNull('is_stock_sufficient'))
            ->where(fn ($q) => $q->where('is_duplicate', false)->orWhereNull('is_duplicate'))
            ->where('net_value', '>=', 55000)
            ->where(fn ($q) => $q->where('has_deprecated_sku', false)->orWhereNull('has_deprecated_sku'))
            ->where(fn ($q) => $q->where('has_gantungan', false)->orWhereNull('has_gantungan'))
            ->count();

        // SKU rejected
        $totalRejected = VendorSalesOrderDRejected::count();

        return [
            Stat::make('SO Imported', number_format($totalImported))
                ->description('Rp ' . number_format($totalImportedValue, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-arrow-up-tray')
                ->color('primary')
                ->chart([4, 6, 8, 5, 7, 9, 8]),

            Stat::make('Aman Dikirim', number_format($totalClean))
                ->description($totalPending . ' pending total')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('success'),

            Stat::make('Invoice Ready', number_format($totalReady))
                ->description('Rp ' . number_format($totalReadyValue, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-bolt')
                ->color('warning')
                ->chart([3, 5, 4, 7, 6, 8, 9]),

            Stat::make('Terkirim ke RCM', number_format($totalSent))
                ->description('Rp ' . number_format($totalSentValue, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-paper-airplane')
                ->color('success')
                ->chart([2, 4, 6, 5, 8, 7, 10]),

            Stat::make('SKU Rejected', number_format($totalRejected))
                ->description('SKU bermasalah')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color($totalRejected > 0 ? 'danger' : 'success'),
        ];
    }
}
