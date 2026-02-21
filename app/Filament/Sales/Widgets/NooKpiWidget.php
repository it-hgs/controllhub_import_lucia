<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class NooKpiWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';
    protected static ?int $sort = 10;

    protected function getStats(): array
    {
        $nooData = $this->getNooMetrics();

        return [
            Stat::make('NOO Bulan Ini', number_format($nooData['this_month']))
                ->description('New Outlet Opened')
                ->icon('heroicon-o-building-storefront')
                ->color('success'),

            Stat::make('NOO Bulan Lalu', number_format($nooData['last_month']))
                ->description($nooData['growth'] >= 0 ? '↑ Growth' : '↓ Decline')
                ->icon('heroicon-o-arrow-trending-up')
                ->color($nooData['growth'] >= 0 ? 'success' : 'danger'),

            Stat::make('NOO YTD', number_format($nooData['ytd']))
                ->description('Tahun ' . date('Y'))
                ->icon('heroicon-o-chart-bar')
                ->color('info'),

            Stat::make('Avg NOO/Bulan', number_format($nooData['avg_monthly'], 1))
                ->description('12 bulan terakhir')
                ->icon('heroicon-o-calculator')
                ->color('warning'),
        ];
    }

    protected function getNooMetrics(): array
    {
        try {
            // NOO this month - customers with first invoice this month
            $thisMonth = DB::connection('sqlsrv_tgu')->selectOne("
                WITH FirstInvoice AS (
                    SELECT Ms_Costumer, MIN(Date_Inv_Main) as first_date
                    FROM Tr_Invoice_Main
                    GROUP BY Ms_Costumer
                )
                SELECT COUNT(*) as cnt
                FROM FirstInvoice
                WHERE first_date >= DATEADD(month, DATEDIFF(month, 0, GETDATE()), 0)
            ");

            // NOO last month
            $lastMonth = DB::connection('sqlsrv_tgu')->selectOne("
                WITH FirstInvoice AS (
                    SELECT Ms_Costumer, MIN(Date_Inv_Main) as first_date
                    FROM Tr_Invoice_Main
                    GROUP BY Ms_Costumer
                )
                SELECT COUNT(*) as cnt
                FROM FirstInvoice
                WHERE first_date >= DATEADD(month, DATEDIFF(month, 0, GETDATE()) - 1, 0)
                  AND first_date < DATEADD(month, DATEDIFF(month, 0, GETDATE()), 0)
            ");

            // NOO YTD
            $ytd = DB::connection('sqlsrv_tgu')->selectOne("
                WITH FirstInvoice AS (
                    SELECT Ms_Costumer, MIN(Date_Inv_Main) as first_date
                    FROM Tr_Invoice_Main
                    GROUP BY Ms_Costumer
                )
                SELECT COUNT(*) as cnt
                FROM FirstInvoice
                WHERE first_date >= DATEADD(year, DATEDIFF(year, 0, GETDATE()), 0)
            ");

            // Avg NOO per month (last 12 months)
            $avgMonthly = DB::connection('sqlsrv_tgu')->selectOne("
                WITH FirstInvoice AS (
                    SELECT Ms_Costumer, MIN(Date_Inv_Main) as first_date
                    FROM Tr_Invoice_Main
                    GROUP BY Ms_Costumer
                )
                SELECT COUNT(*) * 1.0 / 12 as avg_monthly
                FROM FirstInvoice
                WHERE first_date >= DATEADD(month, -12, GETDATE())
            ");

            $thisMonthCount = (int) ($thisMonth->cnt ?? 0);
            $lastMonthCount = (int) ($lastMonth->cnt ?? 0);
            $growth = $lastMonthCount > 0 
                ? (($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100 
                : 0;

            return [
                'this_month' => $thisMonthCount,
                'last_month' => $lastMonthCount,
                'ytd' => (int) ($ytd->cnt ?? 0),
                'avg_monthly' => (float) ($avgMonthly->avg_monthly ?? 0),
                'growth' => $growth,
            ];
        } catch (\Throwable $e) {
            return [
                'this_month' => 0,
                'last_month' => 0,
                'ytd' => 0,
                'avg_monthly' => 0,
                'growth' => 0,
            ];
        }
    }
}
