<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class CustomerSegmentWidget extends ChartWidget
{
    protected ?string $heading = 'Customer Segments';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        try {
            // Get customer segments by activity
            $now = now();
            
            // Active: ordered in last 30 days
            $active = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_d as d')
                ->join('TGU_tr_ordertake_sales_h as h', 'd.order_code_h', '=', 'h.order_code_h')
                ->whereRaw('h.so_date >= DATEADD(day, -30, GETDATE())')
                ->distinct()
                ->count('d.order_outlet_code');

            // At Risk: ordered 31-90 days ago
            $atRisk = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_d as d')
                ->join('TGU_tr_ordertake_sales_h as h', 'd.order_code_h', '=', 'h.order_code_h')
                ->whereRaw('h.so_date >= DATEADD(day, -90, GETDATE())')
                ->whereRaw('h.so_date < DATEADD(day, -30, GETDATE())')
                ->whereNotIn('d.order_outlet_code', function ($query) {
                    $query->select('d2.order_outlet_code')
                        ->from('TGU_tr_ordertake_sales_d as d2')
                        ->join('TGU_tr_ordertake_sales_h as h2', 'd2.order_code_h', '=', 'h2.order_code_h')
                        ->whereRaw('h2.so_date >= DATEADD(day, -30, GETDATE())');
                })
                ->distinct()
                ->count('d.order_outlet_code');

            // Dormant: no order in 90+ days but has history
            $dormant = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_d as d')
                ->join('TGU_tr_ordertake_sales_h as h', 'd.order_code_h', '=', 'h.order_code_h')
                ->whereRaw('h.so_date < DATEADD(day, -90, GETDATE())')
                ->whereNotIn('d.order_outlet_code', function ($query) {
                    $query->select('d2.order_outlet_code')
                        ->from('TGU_tr_ordertake_sales_d as d2')
                        ->join('TGU_tr_ordertake_sales_h as h2', 'd2.order_code_h', '=', 'h2.order_code_h')
                        ->whereRaw('h2.so_date >= DATEADD(day, -90, GETDATE())');
                })
                ->distinct()
                ->count('d.order_outlet_code');

            // New: first order in last 30 days
            $new = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT COUNT(*) as count FROM (
                    SELECT d.order_outlet_code
                    FROM TGU_tr_ordertake_sales_d d
                    JOIN TGU_tr_ordertake_sales_h h ON d.order_code_h = h.order_code_h
                    GROUP BY d.order_outlet_code
                    HAVING MIN(h.so_date) >= DATEADD(day, -30, GETDATE())
                ) t
            ");
        } catch (\Throwable $e) {
            $active = 0;
            $atRisk = 0;
            $dormant = 0;
            $new = (object) ['count' => 0];
        }

        return [
            'datasets' => [
                [
                    'data' => [$active, $new->count ?? 0, $atRisk, $dormant],
                    'backgroundColor' => [
                        '#10b981', // success - active
                        '#3b82f6', // info - new
                        '#f59e0b', // warning - at risk
                        '#ef4444', // danger - dormant
                    ],
                ],
            ],
            'labels' => [
                "Active ({$active})",
                "New (" . ($new->count ?? 0) . ")",
                "At Risk ({$atRisk})",
                "Dormant ({$dormant})",
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}

