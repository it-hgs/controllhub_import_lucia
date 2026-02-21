<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalesKpiWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        // Get invoice data from tgu_tr_invoice_h_import (last 12 months)
        $mtdSummary = $this->getInvoiceSummary('mtd');
        $ytdSummary = $this->getInvoiceSummary('ytd');
        $lastMonthSummary = $this->getInvoiceSummary('last_month');
        
        // Calculate growth
        $salesGrowth = ($lastMonthSummary['total_sales'] > 0) 
            ? (($mtdSummary['total_sales'] - $lastMonthSummary['total_sales']) / $lastMonthSummary['total_sales']) * 100 
            : 0;

        return [
            Stat::make('Invoice MTD', 'Rp ' . number_format($mtdSummary['total_sales'] / 1000000, 1) . ' Jt')
                ->description(number_format($mtdSummary['total_invoices']) . ' invoice | ' . number_format($mtdSummary['total_customers']) . ' customers')
                ->icon('heroicon-o-banknotes')
                ->color('primary'),

            Stat::make('Invoice YTD', 'Rp ' . number_format($ytdSummary['total_sales'] / 1000000000, 2) . ' M')
                ->description(number_format($ytdSummary['total_invoices']) . ' invoice')
                ->icon('heroicon-o-chart-bar')
                ->color('success'),

            Stat::make('Avg Invoice Value', 'Rp ' . number_format($mtdSummary['avg_invoice_value'] / 1000, 0) . 'K')
                ->description('Rata-rata per invoice')
                ->icon('heroicon-o-calculator')
                ->color('info'),

            Stat::make('Growth vs Bulan Lalu', ($salesGrowth >= 0 ? '+' : '') . number_format($salesGrowth, 1) . '%')
                ->description($salesGrowth >= 0 ? '▲ Naik' : '▼ Turun')
                ->icon($salesGrowth >= 0 ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down')
                ->color($salesGrowth >= 0 ? 'success' : 'danger'),
        ];
    }
    
    protected function getInvoiceSummary(string $period): array
    {
        try {
            $dateCondition = match ($period) {
                'mtd' => "invoice_date >= DATEADD(month, DATEDIFF(month, 0, GETDATE()), 0)",
                'ytd' => "invoice_date >= DATEADD(year, DATEDIFF(year, 0, GETDATE()), 0)",
                'last_month' => "invoice_date >= DATEADD(month, DATEDIFF(month, 0, GETDATE()) - 1, 0) AND invoice_date < DATEADD(month, DATEDIFF(month, 0, GETDATE()), 0)",
                default => "invoice_date >= DATEADD(month, -1, GETDATE())",
            };
            
            $result = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    COUNT(DISTINCT invoice_number) as total_invoices,
                    COUNT(DISTINCT ship_to_code) as total_customers,
                    COALESCE(SUM(net_value), 0) as total_sales,
                    COALESCE(AVG(net_value), 0) as avg_invoice_value
                FROM tgu_tr_invoice_h_import
                WHERE {$dateCondition}
            ");

            return [
                'total_invoices' => (int) ($result->total_invoices ?? 0),
                'total_customers' => (int) ($result->total_customers ?? 0),
                'total_sales' => (float) ($result->total_sales ?? 0),
                'avg_invoice_value' => (float) ($result->avg_invoice_value ?? 0),
            ];
        } catch (\Throwable $e) {
            return [
                'total_invoices' => 0,
                'total_customers' => 0,
                'total_sales' => 0,
                'avg_invoice_value' => 0,
            ];
        }
    }
}
