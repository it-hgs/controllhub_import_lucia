<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class PaymentAgingWidget extends ChartWidget
{
    protected ?string $heading = 'Payment Aging (Outstanding AR)';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        // Get payment aging buckets using inv_invoice_date
        $aging = DB::connection('sqlsrv_tgu')->selectOne("
            SELECT 
                SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) <= 30 
                    THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as bucket_current,
                SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 30 AND DATEDIFF(day, inv_invoice_date, GETDATE()) <= 60 
                    THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as bucket_30,
                SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 60 AND DATEDIFF(day, inv_invoice_date, GETDATE()) <= 90 
                    THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as bucket_60,
                SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 90 AND DATEDIFF(day, inv_invoice_date, GETDATE()) <= 120 
                    THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as bucket_90,
                SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 120 
                    THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as bucket_120
            FROM tgu_tr_invoice_d
            WHERE inv_statuspay = '01'
        ");

        $bucketCurrent = ($aging->bucket_current ?? 0) / 1000000;
        $bucket30 = ($aging->bucket_30 ?? 0) / 1000000;
        $bucket60 = ($aging->bucket_60 ?? 0) / 1000000;
        $bucket90 = ($aging->bucket_90 ?? 0) / 1000000;
        $bucket120 = ($aging->bucket_120 ?? 0) / 1000000;

        return [
            'datasets' => [
                [
                    'label' => 'Outstanding (Juta Rp)',
                    'data' => [
                        round($bucketCurrent, 1),
                        round($bucket30, 1),
                        round($bucket60, 1),
                        round($bucket90, 1),
                        round($bucket120, 1),
                    ],
                    'backgroundColor' => [
                        '#10b981', // success - current
                        '#3b82f6', // info - 30 days
                        '#f59e0b', // warning - 60 days
                        '#ef4444', // danger - 90 days
                        '#7c3aed', // purple - 120+ days
                    ],
                ],
            ],
            'labels' => [
                'Current (0-30)',
                '31-60 Days',
                '61-90 Days',
                '91-120 Days',
                '120+ Days',
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => 'Juta Rupiah',
                    ],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
        ];
    }
}

