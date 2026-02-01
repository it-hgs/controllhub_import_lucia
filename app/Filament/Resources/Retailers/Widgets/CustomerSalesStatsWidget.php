<?php

namespace App\Filament\Resources\Retailers\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CustomerSalesStatsWidget extends StatsOverviewWidget
{
    public ?Model $record = null;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        if (!$this->record) {
            return [];
        }

        $customerCode = $this->record->code;

        // Get sales stats from ordertake tables
        try {
            $salesStats = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h as h')
                ->join('TGU_tr_ordertake_sales_d as d', 'h.order_code_h', '=', 'd.order_code_h')
                ->leftJoin('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->where('d.order_outlet_code', $customerCode)
                ->selectRaw('COUNT(DISTINCT h.so_number) as total_orders')
                ->selectRaw('SUM(ISNULL(p.order_total_value_after_disc_ppn, 0)) as total_value')
                ->selectRaw('MAX(h.so_date) as last_order_date')
                ->first();
        } catch (\Throwable $e) {
            $salesStats = (object) ['total_orders' => 0, 'total_value' => 0, 'last_order_date' => null];
        }

        // Get payment stats from invoice
        try {
            $paymentStats = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d')
                ->where('inv_retailer_code', $customerCode)
                ->selectRaw('COUNT(*) as total_invoices')
                ->selectRaw('SUM(ISNULL(inv_value, 0)) as total_invoice_value')
                ->selectRaw('SUM(ISNULL(inv_valuepay, 0)) as total_paid')
                ->selectRaw("SUM(CASE WHEN inv_statuspay = '01' THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as outstanding")
                ->first();
        } catch (\Throwable $e) {
            $paymentStats = (object) ['total_invoices' => 0, 'total_invoice_value' => 0, 'total_paid' => 0, 'outstanding' => 0];
        }

        $totalOrders = $salesStats->total_orders ?? 0;
        $totalValue = $salesStats->total_value ?? 0;
        $lastOrderDate = $salesStats->last_order_date;
        $outstanding = $paymentStats->outstanding ?? 0;
        $totalPaid = $paymentStats->total_paid ?? 0;

        // Calculate days since last order
        $daysSinceLastOrder = $lastOrderDate 
            ? now()->diffInDays(\Carbon\Carbon::parse($lastOrderDate))
            : null;

        // Average order value
        $avgOrderValue = $totalOrders > 0 ? $totalValue / $totalOrders : 0;

        return [
            Stat::make('Total Orders', number_format($totalOrders))
                ->description($lastOrderDate ? 'Terakhir: ' . \Carbon\Carbon::parse($lastOrderDate)->format('d M Y') : 'Belum ada order')
                ->icon('heroicon-o-shopping-cart')
                ->color('primary'),

            Stat::make('Total Penjualan', 'Rp ' . number_format($totalValue, 0, ',', '.'))
                ->description('Avg: Rp ' . number_format($avgOrderValue, 0, ',', '.') . ' / order')
                ->icon('heroicon-o-currency-dollar')
                ->color('success'),

            Stat::make('Outstanding', 'Rp ' . number_format($outstanding, 0, ',', '.'))
                ->description('Piutang belum lunas')
                ->icon('heroicon-o-exclamation-triangle')
                ->color($outstanding > 0 ? 'warning' : 'success'),

            Stat::make('Total Dibayar', 'Rp ' . number_format($totalPaid, 0, ',', '.'))
                ->description('Pembayaran masuk')
                ->icon('heroicon-o-banknotes')
                ->color('info'),
        ];
    }
}

