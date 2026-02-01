<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class PaymentMethodWidget extends ChartWidget
{
    protected ?string $heading = 'Payment Methods Distribution';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $data = DB::connection('sqlsrv_tgu')->select("
            SELECT 
                ISNULL(inv_type, 'Unknown') as payment_type,
                SUM(value_faktur_cash + ISNULL(inv_value_giro, 0)) as total
            FROM tgu_tr_invsales_pay_d
            GROUP BY inv_type
            ORDER BY total DESC
        ");

        $labels = [];
        $values = [];
        $colors = [
            'Cash' => '#22c55e',
            'Dompet' => '#3b82f6',
            'Bukti Transfer' => '#8b5cf6',
            'Giro and Cash' => '#f59e0b',
            'Bukti Transfer and Cash' => '#ec4899',
            'Giro' => '#ef4444',
            'Unknown' => '#6b7280',
        ];
        $backgroundColors = [];

        foreach ($data as $row) {
            $labels[] = $row->payment_type;
            $values[] = round($row->total / 1000000000, 2); // Convert to billions
            $backgroundColors[] = $colors[$row->payment_type] ?? '#6b7280';
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total (Miliar Rp)',
                    'data' => $values,
                    'backgroundColor' => $backgroundColors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'right',
                ],
            ],
        ];
    }
}
