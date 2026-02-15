<?php

namespace App\Filament\Widgets;

use App\Models\VendorSalesOrderDRejected;
use Filament\Widgets\ChartWidget;

class VendorSoRejectionTypeWidget extends ChartWidget
{
    protected ?string $heading = 'Rejection per Tipe';
    protected ?string $description = 'Distribusi alasan SKU ditolak';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $types = VendorSalesOrderDRejected::selectRaw('rejection_type, COUNT(*) as total')
            ->groupBy('rejection_type')
            ->orderByDesc('total')
            ->get();

        if ($types->isEmpty()) {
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

        $labelMap = [
            'sku_invalid' => 'SKU Tidak Valid',
            'sku_deprecated' => 'SKU Deprecated',
            'sku_duplicate' => 'SKU Duplicate',
            'stock_insufficient' => 'Stock Kurang',
            'manual_reject' => 'Manual Reject',
        ];

        $colorMap = [
            'sku_invalid' => '#ef4444',
            'sku_deprecated' => '#f59e0b',
            'sku_duplicate' => '#eab308',
            'stock_insufficient' => '#3b82f6',
            'manual_reject' => '#6b7280',
        ];

        $labels = [];
        $data = [];
        $colors = [];

        foreach ($types as $type) {
            $labels[] = $labelMap[$type->rejection_type] ?? $type->rejection_type;
            $data[] = $type->total;
            $colors[] = $colorMap[$type->rejection_type] ?? '#9ca3af';
        }

        return [
            'datasets' => [
                [
                    'label' => 'SKU Rejected',
                    'data' => $data,
                    'backgroundColor' => $colors,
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
