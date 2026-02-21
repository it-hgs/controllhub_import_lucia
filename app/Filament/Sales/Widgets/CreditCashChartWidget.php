<?php

namespace App\Filament\Sales\Widgets;

use App\Services\SalesDashboardService;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;
use Carbon\Carbon;

class CreditCashChartWidget extends ChartWidget
{
    protected ?string $heading = 'Metode Pembayaran';
    protected int|string|array $columnSpan = 1;
    protected ?string $maxHeight = '300px';
    protected static ?int $sort = 4;

    public ?string $filterStartDate = null;
    public ?string $filterEndDate = null;

    public function mount(): void
    {
        $this->filterEndDate = Carbon::now()->format('Y-m-d');
        $this->filterStartDate = Carbon::now()->subMonths(3)->startOfMonth()->format('Y-m-d');
    }

    #[On('dashboard-filter-updated')]
    public function onFilterUpdated(string $startDate, string $endDate): void
    {
        $this->filterStartDate = $startDate;
        $this->filterEndDate = $endDate;
        $this->updateChartData();
    }

    protected function getData(): array
    {
        try {
            $service = app(SalesDashboardService::class);
            $data = $service->getCreditCashRatio(
                Carbon::parse($this->filterStartDate),
                Carbon::parse($this->filterEndDate)
            );

            $labels = [];
            $values = [];
            $colors = [
                '#10b981', // Green
                '#3b82f6', // Blue
                '#f59e0b', // Yellow
                '#8b5cf6', // Purple
                '#ef4444', // Red
                '#ec4899', // Pink
            ];

            foreach ($data['types'] as $index => $type) {
                $labels[] = $type['type'];
                $values[] = $type['count'];
            }

            return [
                'datasets' => [
                    [
                        'data' => $values,
                        'backgroundColor' => array_slice($colors, 0, count($values)),
                    ],
                ],
                'labels' => $labels,
            ];
        } catch (\Throwable $e) {
            return [
                'datasets' => [['data' => []]],
                'labels' => [],
            ];
        }
    }

    public function getHeading(): ?string
    {
        $start = Carbon::parse($this->filterStartDate);
        $end = Carbon::parse($this->filterEndDate);
        
        return 'Metode Pembayaran (' . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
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
