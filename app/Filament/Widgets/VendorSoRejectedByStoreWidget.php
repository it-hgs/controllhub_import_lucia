<?php

namespace App\Filament\Widgets;

use App\Models\VendorSalesOrderDRejected;
use Filament\Widgets\ChartWidget;

class VendorSoRejectedByStoreWidget extends ChartWidget
{
    protected ?string $heading = 'Top 10 Toko Paling Banyak SKU Ditolak';
    protected ?string $description = 'Toko yang sering punya SKU bermasalah';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $topStores = VendorSalesOrderDRejected::selectRaw('retailer_code, retailer_name, COUNT(*) as total')
            ->whereNotNull('retailer_code')
            ->groupBy('retailer_code', 'retailer_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        if ($topStores->isEmpty()) {
            return [
                'datasets' => [
                    [
                        'label' => 'SKU Rejected',
                        'data' => [0],
                        'backgroundColor' => ['#d1d5db'],
                    ],
                ],
                'labels' => ['Tidak ada data'],
            ];
        }

        $labels = [];
        $data = [];
        $colors = [
            '#ef4444', '#f97316', '#f59e0b', '#eab308', '#84cc16',
            '#22c55e', '#14b8a6', '#06b6d4', '#3b82f6', '#8b5cf6',
        ];

        foreach ($topStores as $i => $store) {
            $name = $store->retailer_name
                ? mb_substr($store->retailer_name, 0, 20)
                : $store->retailer_code;
            $labels[] = $name;
            $data[] = $store->total;
        }

        return [
            'datasets' => [
                [
                    'label' => 'SKU Rejected',
                    'data' => $data,
                    'backgroundColor' => array_slice($colors, 0, count($data)),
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
