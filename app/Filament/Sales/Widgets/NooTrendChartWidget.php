<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Carbon\Carbon;

class NooTrendChartWidget extends ChartWidget
{
    protected ?string $heading = 'NOO Trend';
    protected int|string|array $columnSpan = 1;
    protected static ?int $sort = 7;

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
        $data = $this->getNooTrend();

        return [
            'datasets' => [
                [
                    'label' => 'New Outlets',
                    'data' => array_column($data, 'count'),
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#10b981',
                    'borderWidth' => 2,
                ],
            ],
            'labels' => array_column($data, 'month'),
        ];
    }

    public function getHeading(): ?string
    {
        $start = Carbon::parse($this->filterStartDate);
        $end = Carbon::parse($this->filterEndDate);
        
        return 'NOO Trend (' . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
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
                    'title' => ['display' => true, 'text' => 'New Outlets'],
                ],
            ],
            'plugins' => [
                'legend' => ['display' => false],
            ],
        ];
    }

    protected function getNooTrend(): array
    {
        try {
            $data = DB::connection('sqlsrv_tgu')->select("
                WITH FirstInvoice AS (
                    SELECT Ms_Costumer, MIN(Date_Inv_Main) as first_date
                    FROM Tr_Invoice_Main
                    GROUP BY Ms_Costumer
                )
                SELECT 
                    FORMAT(first_date, 'yyyy-MM') as month,
                    COUNT(*) as cnt
                FROM FirstInvoice
                WHERE first_date BETWEEN ? AND ?
                GROUP BY FORMAT(first_date, 'yyyy-MM')
                ORDER BY FORMAT(first_date, 'yyyy-MM')
            ", [$this->filterStartDate, $this->filterEndDate]);

            return collect($data)->map(fn($row) => [
                'month' => $row->month,
                'count' => (int) $row->cnt,
            ])->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
