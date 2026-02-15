<?php

namespace App\Filament\Widgets;

use App\Models\VendorSalesOrderH;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class VendorSoDailyImportWidget extends ChartWidget
{
    protected ?string $heading = 'Import SO per Hari (7 Hari Terakhir)';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $userId = Auth::id();
        $labels = [];
        $counts = [];
        $values = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels[] = $date->format('d M');

            $dayCount = VendorSalesOrderH::where('user_id', $userId)
                ->whereDate('created_at', $date->toDateString())
                ->count();
            $counts[] = $dayCount;

            $dayValue = VendorSalesOrderH::where('user_id', $userId)
                ->whereDate('created_at', $date->toDateString())
                ->sum('net_value');
            $values[] = round($dayValue / 1000000, 1); // Jutaan
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah SO',
                    'data' => $counts,
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Nilai (Juta Rp)',
                    'data' => $values,
                    'borderColor' => '#22c55e',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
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
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
