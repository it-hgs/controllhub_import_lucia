<?php

namespace App\Filament\Sales\Widgets;

use App\Services\SalesDashboardService;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;
use Carbon\Carbon;

class ArAgingChartWidget extends ChartWidget
{
    protected ?string $heading = 'AR Aging';
    protected int|string|array $columnSpan = 1;
    protected ?string $maxHeight = '300px';
    protected static ?int $sort = 3;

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
            $arAging = $service->getArAging();

            $labels = [];
            $values = [];
            $colors = [
                'Current' => '#10b981',      // Green
                '1-30 Days' => '#3b82f6',    // Blue
                '31-60 Days' => '#f59e0b',   // Yellow
                '61-90 Days' => '#f97316',   // Orange
                '>90 Days' => '#ef4444',     // Red
            ];

            foreach ($arAging['buckets'] as $bucket => $data) {
                $labels[] = $bucket;
                $values[] = round($data['value'] / 1000000, 1); // in millions
            }

            return [
                'datasets' => [
                    [
                        'label' => 'AR (Juta Rp)',
                        'data' => $values,
                        'backgroundColor' => array_values($colors),
                        'borderWidth' => 0,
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
        $end = Carbon::parse($this->filterEndDate);
        
        return 'AR Aging (as of ' . $end->format('d M Y') . ')';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'title' => ['display' => true, 'text' => 'Juta Rp'],
                    'beginAtZero' => true,
                ],
            ],
        ];
    }
}
