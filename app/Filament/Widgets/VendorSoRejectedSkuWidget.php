<?php

namespace App\Filament\Widgets;

use App\Models\VendorSalesOrderDRejected;
use Filament\Widgets\ChartWidget;

class VendorSoRejectedSkuWidget extends ChartWidget
{
    protected ?string $heading = 'Top 10 SKU Paling Sering Ditolak';
    protected ?string $description = 'SKU yang sering bermasalah perlu evaluasi';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $topSkus = VendorSalesOrderDRejected::selectRaw('stock_keeping_unit, product_name_from_master, COUNT(*) as total')
            ->groupBy('stock_keeping_unit', 'product_name_from_master')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        if ($topSkus->isEmpty()) {
            return [
                'datasets' => [
                    [
                        'label' => 'Jumlah Reject',
                        'data' => [0],
                        'backgroundColor' => ['#d1d5db'],
                    ],
                ],
                'labels' => ['Tidak ada data'],
            ];
        }

        $labels = [];
        $data = [];

        foreach ($topSkus as $sku) {
            $productName = $sku->product_name_from_master
                ? mb_substr($sku->product_name_from_master, 0, 25)
                : $sku->stock_keeping_unit;
            $labels[] = $productName;
            $data[] = $sku->total;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Reject',
                    'data' => $data,
                    'backgroundColor' => '#ef4444',
                    'borderRadius' => 4,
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
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                ],
            ],
        ];
    }
}
