<?php

namespace App\Filament\Widgets\Analytics;

use App\Services\SalesAnalyticsService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesComparisonWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $service = app(SalesAnalyticsService::class);
        $comparison = $service->getPeriodComparison('month');

        $salesGrowth = $comparison['growth']['sales'];
        $ordersGrowth = $comparison['growth']['orders'];

        return [
            Stat::make('Sales Bulan Ini', 'Rp ' . number_format($comparison['current']['sales'] / 1000000, 1) . ' Jt')
                ->description($salesGrowth >= 0 ? "▲ {$salesGrowth}% vs bulan lalu" : "▼ " . abs($salesGrowth) . "% vs bulan lalu")
                ->icon('heroicon-o-currency-dollar')
                ->color($salesGrowth >= 0 ? 'success' : 'danger'),

            Stat::make('Orders Bulan Ini', number_format($comparison['current']['orders']))
                ->description($ordersGrowth >= 0 ? "▲ {$ordersGrowth}% vs bulan lalu" : "▼ " . abs($ordersGrowth) . "% vs bulan lalu")
                ->icon('heroicon-o-shopping-cart')
                ->color($ordersGrowth >= 0 ? 'success' : 'danger'),

            Stat::make('Sales Bulan Lalu', 'Rp ' . number_format($comparison['previous']['sales'] / 1000000, 1) . ' Jt')
                ->description($comparison['previous']['period'])
                ->icon('heroicon-o-calendar')
                ->color('gray'),

            Stat::make('Orders Bulan Lalu', number_format($comparison['previous']['orders']))
                ->description($comparison['previous']['period'])
                ->icon('heroicon-o-clock')
                ->color('gray'),
        ];
    }
}

