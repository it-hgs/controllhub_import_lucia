<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ArByStoreTypeWidget extends ChartWidget
{
    protected ?string $heading = 'AR by Store Type';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $data = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                ISNULL(r.sales_attribute, 'Unknown') as tipe_toko,
                SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as outstanding
            FROM tgu_tr_invoice_d inv
            LEFT JOIN tgu_ms_retailer r ON inv.inv_retailer_code = r.code
            WHERE inv.inv_statuspay = '01'
            GROUP BY r.sales_attribute
            ORDER BY outstanding DESC
        ");

        $labels = [];
        $values = [];
        $colors = [
            'Credit' => '#ef4444',
            'Cash' => '#22c55e',
            'CASH/ TRANSFER' => '#3b82f6',
            'Unknown' => '#6b7280',
            '0' => '#f59e0b',
            'NONE' => '#8b5cf6',
        ];
        $backgroundColors = [];

        foreach ($data as $row) {
            $label = $row->tipe_toko ?: '(empty)';
            $labels[] = $label;
            $values[] = round($row->outstanding / 1000000, 2); // Convert to millions
            $backgroundColors[] = $colors[$label] ?? '#6b7280';
        }

        return [
            'datasets' => [
                [
                    'label' => 'Outstanding (Juta Rp)',
                    'data' => $values,
                    'backgroundColor' => $backgroundColors,
                ],
            ],
            'labels' => $labels,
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
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
