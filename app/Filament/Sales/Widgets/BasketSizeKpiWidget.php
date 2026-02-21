<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class BasketSizeKpiWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';
    protected static ?int $sort = 12;

    protected function getStats(): array
    {
        $basket = $this->getBasketMetrics();

        return [
            Stat::make('Avg Invoice Value', 'Rp ' . number_format($basket['avg_value'] / 1000, 0) . 'K')
                ->description('Per transaksi')
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make('Avg Lines/Invoice', number_format($basket['avg_lines'], 1))
                ->description('Jumlah SKU')
                ->icon('heroicon-o-queue-list')
                ->color('info'),

            Stat::make('Avg Qty/Invoice', number_format($basket['avg_qty'], 1))
                ->description('Unit per transaksi')
                ->icon('heroicon-o-cube')
                ->color('warning'),

            Stat::make('Avg Qty/Line', number_format($basket['avg_qty_per_line'], 1))
                ->description('Unit per SKU')
                ->icon('heroicon-o-squares-2x2')
                ->color('primary'),
        ];
    }

    protected function getBasketMetrics(): array
    {
        try {
            $result = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    AVG(invoice_value) as avg_value,
                    AVG(line_count) as avg_lines,
                    AVG(total_qty) as avg_qty,
                    CASE WHEN AVG(line_count) > 0 THEN AVG(total_qty) / AVG(line_count) ELSE 0 END as avg_qty_per_line
                FROM (
                    SELECT 
                        i.Tr_Inv_Main_Code,
                        i.Value_Inv_Main as invoice_value,
                        COUNT(p.Ms_SKU) as line_count,
                        SUM(p.Qty_in) as total_qty
                    FROM Tr_Invoice_Main i
                    LEFT JOIN Tr_Invoice_main_product p ON i.Tr_Inv_Main_Code = p.Tr_Inv_Main_Code
                    WHERE i.Date_Inv_Main >= DATEADD(month, -3, GETDATE())
                    GROUP BY i.Tr_Inv_Main_Code, i.Value_Inv_Main
                ) sub
            ");

            return [
                'avg_value' => (float) ($result->avg_value ?? 0),
                'avg_lines' => (float) ($result->avg_lines ?? 0),
                'avg_qty' => (float) ($result->avg_qty ?? 0),
                'avg_qty_per_line' => (float) ($result->avg_qty_per_line ?? 0),
            ];
        } catch (\Throwable $e) {
            return [
                'avg_value' => 0,
                'avg_lines' => 0,
                'avg_qty' => 0,
                'avg_qty_per_line' => 0,
            ];
        }
    }
}
