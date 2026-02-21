<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Carbon\Carbon;

class SalesTrendChartWidget extends ChartWidget
{
    protected ?string $heading = 'Invoice Trend';
    protected int|string|array $columnSpan = 1;
    protected ?string $maxHeight = '300px';
    protected static ?int $sort = 1;
    
    // Use custom view with granularity buttons
    protected string $view = 'filament.sales.widgets.sales-trend-chart-widget';

    public ?string $filterStartDate = null;
    public ?string $filterEndDate = null;
    
    // Granularity: year, month, week, day
    public string $granularity = 'month';

    public function mount(): void
    {
        $this->filterEndDate = Carbon::now()->format('Y-m-d');
        $this->filterStartDate = Carbon::now()->startOfYear()->format('Y-m-d');
    }

    #[On('dashboard-filter-updated')]
    public function onFilterUpdated(string $startDate, string $endDate): void
    {
        $this->filterStartDate = $startDate;
        $this->filterEndDate = $endDate;
        $this->updateChartData();
    }
    
    /**
     * Change granularity and refresh chart
     */
    public function setGranularity(string $granularity): void
    {
        $this->granularity = $granularity;
        $this->updateChartData();
    }

    protected function getData(): array
    {
        try {
            // Get format based on granularity
            $dateFormat = match($this->granularity) {
                'year' => 'yyyy',
                'month' => 'yyyy-MM',
                'week' => 'yyyy-ww',  // ISO week
                'day' => 'yyyy-MM-dd',
                default => 'yyyy-MM',
            };
            
            // Query for Cash sales
            $cashData = DB::connection('sqlsrv_tgu')
                ->table('Tr_Invoice_Main')
                ->selectRaw("FORMAT(Date_Inv_Main, '{$dateFormat}') as period")
                ->selectRaw('SUM(Value_Inv_Main) as total_sales')
                ->selectRaw('COUNT(Tr_Inv_Main_Code) as invoice_count')
                ->whereBetween('Date_Inv_Main', [$this->filterStartDate, $this->filterEndDate])
                ->whereIn('Ms_Inv_Type', ['Cash', 'CS', ''])
                ->groupByRaw("FORMAT(Date_Inv_Main, '{$dateFormat}')")
                ->orderByRaw("FORMAT(Date_Inv_Main, '{$dateFormat}')")
                ->get()
                ->keyBy('period');
            
            // Query for Credit sales
            $creditData = DB::connection('sqlsrv_tgu')
                ->table('Tr_Invoice_Main')
                ->selectRaw("FORMAT(Date_Inv_Main, '{$dateFormat}') as period")
                ->selectRaw('SUM(Value_Inv_Main) as total_sales')
                ->selectRaw('COUNT(Tr_Inv_Main_Code) as invoice_count')
                ->whereBetween('Date_Inv_Main', [$this->filterStartDate, $this->filterEndDate])
                ->where('Ms_Inv_Type', 'Credit')
                ->groupByRaw("FORMAT(Date_Inv_Main, '{$dateFormat}')")
                ->orderByRaw("FORMAT(Date_Inv_Main, '{$dateFormat}')")
                ->get()
                ->keyBy('period');
            
            // Merge periods and create consistent labels
            $allPeriods = $cashData->keys()->merge($creditData->keys())->unique()->sort()->values();
            
            $labels = $allPeriods->toArray();
            $cashSales = $allPeriods->map(fn($p) => round(($cashData[$p]->total_sales ?? 0) / 1000000, 1))->toArray();
            $creditSales = $allPeriods->map(fn($p) => round(($creditData[$p]->total_sales ?? 0) / 1000000, 1))->toArray();
            
            // Format labels for display
            $formattedLabels = $allPeriods->map(function($period) {
                return match($this->granularity) {
                    'year' => $period,
                    'month' => Carbon::createFromFormat('Y-m', $period)->format('M Y'),
                    'week' => 'W' . substr($period, -2) . ' ' . substr($period, 0, 4),
                    'day' => Carbon::parse($period)->format('d M'),
                    default => $period,
                };
            })->toArray();
            
        } catch (\Throwable $e) {
            $formattedLabels = [];
            $cashSales = [];
            $creditSales = [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Cash (Juta Rp)',
                    'data' => $cashSales,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.2)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Credit (Juta Rp)',
                    'data' => $creditSales,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.2)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $formattedLabels,
        ];
    }

    public function getHeading(): ?string
    {
        $start = Carbon::parse($this->filterStartDate);
        $end = Carbon::parse($this->filterEndDate);
        
        $granularityLabel = match($this->granularity) {
            'year' => 'Tahunan',
            'month' => 'Bulanan',
            'week' => 'Mingguan',
            'day' => 'Harian',
            default => 'Bulanan',
        };
        
        return "Invoice Trend - {$granularityLabel} (" . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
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
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'left',
                    'title' => ['display' => true, 'text' => 'Sales (Juta Rp)'],
                    'stacked' => false,
                ],
            ],
            'plugins' => [
                'legend' => ['display' => true, 'position' => 'top'],
                'tooltip' => [
                    'mode' => 'index',
                    'intersect' => false,
                ],
            ],
            'interaction' => [
                'mode' => 'nearest',
                'axis' => 'x',
                'intersect' => false,
            ],
        ];
    }
}
