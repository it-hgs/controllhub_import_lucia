<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class SalesTrendWidget extends ChartWidget
{
    protected ?string $heading = 'Sales Trend (12 Bulan Terakhir)';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        try {
            $data = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h as h')
                ->join('TGU_tr_ordertake_sales_d as d', 'h.order_code_h', '=', 'd.order_code_h')
                ->join('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->selectRaw("FORMAT(h.so_date, 'yyyy-MM') as month")
                ->selectRaw('SUM(p.order_total_value_after_disc_ppn) as total_sales')
                ->selectRaw('COUNT(DISTINCT h.so_number) as order_count')
                ->whereRaw('h.so_date >= DATEADD(month, -12, GETDATE())')
                ->groupByRaw("FORMAT(h.so_date, 'yyyy-MM')")
                ->orderByRaw("FORMAT(h.so_date, 'yyyy-MM')")
                ->get();

            $labels = $data->pluck('month')->toArray();
            $salesData = $data->pluck('total_sales')->map(fn ($v) => $v / 1000000)->toArray(); // in millions
            $orderData = $data->pluck('order_count')->toArray();
        } catch (\Throwable $e) {
            $labels = [];
            $salesData = [];
            $orderData = [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Sales (Juta Rp)',
                    'data' => $salesData,
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Orders',
                    'data' => $orderData,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => false,
                    'tension' => 0.3,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'left',
                    'title' => [
                        'display' => true,
                        'text' => 'Sales (Juta)',
                    ],
                ],
                'y1' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'right',
                    'title' => [
                        'display' => true,
                        'text' => 'Orders',
                    ],
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}

