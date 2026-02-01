<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class CollectionPerformanceWidget extends ChartWidget
{
    protected ?string $heading = 'Collection Performance';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $data = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                ISNULL(invsales_from, 'Other') as source,
                COUNT(*) as payment_count,
                SUM(value_faktur_cash + inv_value_giro) as total_collected
            FROM tgu_tr_invsales_pay_d
            WHERE invsales_from IN ('Driver', 'Sales')
               OR invsales_from IS NULL
            GROUP BY invsales_from
            ORDER BY total_collected DESC
        ");

        $labels = [];
        $countValues = [];
        $amountValues = [];

        foreach ($data as $row) {
            $labels[] = $row->source ?: 'Other';
            $countValues[] = $row->payment_count;
            $amountValues[] = round($row->total_collected / 1000000000, 2); // Billions
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Collected (Miliar Rp)',
                    'data' => $amountValues,
                    'backgroundColor' => ['#22c55e', '#3b82f6', '#f59e0b', '#6b7280'],
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
