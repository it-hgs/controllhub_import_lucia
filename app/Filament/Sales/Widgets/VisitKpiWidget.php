<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class VisitKpiWidget extends BaseWidget
{
    protected static ?int $sort = 15;
    protected ?string $pollingInterval = '300s';
    protected static bool $isLazy = true;

    protected function getStats(): array
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth()->format('Y-m-d');
        $endOfMonth = $now->copy()->endOfMonth()->format('Y-m-d');
        $today = $now->format('Y-m-d');
        
        // Bulan lalu
        $lastMonth = $now->copy()->subMonth();
        $lastMonthStart = $lastMonth->copy()->startOfMonth()->format('Y-m-d');
        $lastMonthEnd = $lastMonth->copy()->endOfMonth()->format('Y-m-d');

        // Get visit metrics from invoices
        // Total invoice visits = total kunjungan yang menghasilkan order
        $metrics = $this->getVisitMetrics($startOfMonth, $today);
        $lastMonthMetrics = $this->getVisitMetrics($lastMonthStart, $lastMonthEnd);

        // Planned visits (PJP assigned customers who received invoices)
        $plannedCalls = $metrics['planned_calls'] ?? 0;
        $extraCalls = $metrics['extra_calls'] ?? 0;
        $totalVisits = $plannedCalls + $extraCalls;

        // Effective calls (visits that resulted in orders > threshold)
        $effectiveCalls = $metrics['effective_calls'] ?? 0;
        
        // Strike rate = effective / total visits
        $strikeRate = $totalVisits > 0 ? round(($effectiveCalls / $totalVisits) * 100, 1) : 0;

        // Last month comparison
        $lastTotalVisits = ($lastMonthMetrics['planned_calls'] ?? 0) + ($lastMonthMetrics['extra_calls'] ?? 0);
        $lastStrikeRate = $lastTotalVisits > 0 
            ? round((($lastMonthMetrics['effective_calls'] ?? 0) / $lastTotalVisits) * 100, 1) 
            : 0;

        // EC Rate
        $ecRate = $totalVisits > 0 ? round(($extraCalls / $totalVisits) * 100, 1) : 0;
        $lastEcRate = $lastTotalVisits > 0 
            ? round((($lastMonthMetrics['extra_calls'] ?? 0) / $lastTotalVisits) * 100, 1)
            : 0;

        return [
            Stat::make('Total Visit (MTD)', number_format($totalVisits))
                ->description($this->getChangeDescription($totalVisits, $lastTotalVisits))
                ->descriptionIcon($totalVisits >= $lastTotalVisits ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($totalVisits >= $lastTotalVisits ? 'success' : 'danger')
                ->chart($this->getVisitTrend()),

            Stat::make('Planned Call (PC)', number_format($plannedCalls))
                ->description($this->getChangeDescription($plannedCalls, $lastMonthMetrics['planned_calls'] ?? 0))
                ->descriptionIcon($plannedCalls >= ($lastMonthMetrics['planned_calls'] ?? 0) ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color('info'),

            Stat::make('Extra Call (EC)', number_format($extraCalls) . " ({$ecRate}%)")
                ->description($this->getChangeDescription($extraCalls, $lastMonthMetrics['extra_calls'] ?? 0))
                ->descriptionIcon($extraCalls >= ($lastMonthMetrics['extra_calls'] ?? 0) ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color('warning'),

            Stat::make('Strike Rate', "{$strikeRate}%")
                ->description($strikeRate >= $lastStrikeRate ? "↑ vs bulan lalu ({$lastStrikeRate}%)" : "↓ vs bulan lalu ({$lastStrikeRate}%)")
                ->descriptionIcon($strikeRate >= $lastStrikeRate ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($strikeRate >= 75 ? 'success' : ($strikeRate >= 50 ? 'warning' : 'danger')),
        ];
    }

    private function getVisitMetrics(string $startDate, string $endDate): array
    {
        // Get planned customers (from PJP assignments)
        $plannedCustomers = DB::table('pjp_assignments')
            ->pluck('retailer_code')
            ->toArray();

        // Get invoice data with customer classification
        $query = DB::connection('sqlsrv_tgu')
            ->table('Tr_Invoice_Main as i')
            ->selectRaw("
                COUNT(DISTINCT i.Tr_Inv_Main_Code) as total_invoices,
                COUNT(DISTINCT CASE WHEN i.Ms_Costumer IN ('" . implode("','", array_map(fn($c) => addslashes($c), $plannedCustomers)) . "') THEN i.Tr_Inv_Main_Code END) as planned_calls,
                COUNT(DISTINCT CASE WHEN i.Ms_Costumer NOT IN ('" . implode("','", array_map(fn($c) => addslashes($c), $plannedCustomers)) . "') THEN i.Tr_Inv_Main_Code END) as extra_calls,
                COUNT(DISTINCT CASE WHEN i.Value_Inv_Main >= 100000 THEN i.Tr_Inv_Main_Code END) as effective_calls
            ")
            ->whereBetween('i.Date_Inv_Main', [$startDate, $endDate]);

        // Handle empty planned customers
        if (empty($plannedCustomers)) {
            $query = DB::connection('sqlsrv_tgu')
                ->table('Tr_Invoice_Main as i')
                ->selectRaw("
                    COUNT(DISTINCT i.Tr_Inv_Main_Code) as total_invoices,
                    0 as planned_calls,
                    COUNT(DISTINCT i.Tr_Inv_Main_Code) as extra_calls,
                    COUNT(DISTINCT CASE WHEN i.Value_Inv_Main >= 100000 THEN i.Tr_Inv_Main_Code END) as effective_calls
                ")
                ->whereBetween('i.Date_Inv_Main', [$startDate, $endDate]);
        }

        return (array) $query->first();
    }

    private function getVisitTrend(): array
    {
        // Last 7 days trend
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $count = DB::connection('sqlsrv_tgu')
                ->table('Tr_Invoice_Main')
                ->whereDate('Date_Inv_Main', $date)
                ->count();
            $trend[] = $count;
        }
        return $trend;
    }

    private function getChangeDescription(int $current, int $previous): string
    {
        if ($previous == 0) {
            return $current > 0 ? "Baru" : "-";
        }
        
        $change = $current - $previous;
        $percent = round(abs($change / $previous) * 100, 1);
        
        if ($change >= 0) {
            return "↑ {$percent}% vs bulan lalu";
        }
        return "↓ {$percent}% vs bulan lalu";
    }
}
