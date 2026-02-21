<?php

namespace App\Filament\Sales\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class SalesDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static ?string $navigationLabel = 'Dashboard';
    protected static ?string $title = 'Sales Dashboard';
    protected static ?int $navigationSort = -2;

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    // Override to prevent auto-discovered widgets from showing
    public function getWidgets(): array
    {
        return [];
    }

    public function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Sales\Widgets\DashboardFilterWidget::class,
            \App\Filament\Sales\Widgets\SalesKpiWidget::class,
            \App\Filament\Sales\Widgets\CollectionKpiWidget::class,
            \App\Filament\Sales\Widgets\NooKpiWidget::class,
            \App\Filament\Sales\Widgets\BasketSizeKpiWidget::class,
            \App\Filament\Sales\Widgets\VisitKpiWidget::class,
        ];
    }

    public function getFooterWidgets(): array
    {
        return [
            // Row 1: Trend & Leaderboard
            \App\Filament\Sales\Widgets\SalesTrendChartWidget::class,
            \App\Filament\Sales\Widgets\SalespersonLeaderboardWidget::class,
            
            // Row 2: AR & Payment Method
            \App\Filament\Sales\Widgets\ArAgingChartWidget::class,
            \App\Filament\Sales\Widgets\CreditCashChartWidget::class,
            
            // Row 3: Customers & Products
            \App\Filament\Sales\Widgets\TopCustomersWidget::class,
            \App\Filament\Sales\Widgets\TopProductsWidget::class,
            
            // Row 4: NOO 
            \App\Filament\Sales\Widgets\NooTrendChartWidget::class,
            \App\Filament\Sales\Widgets\NooListWidget::class,
            
            // Row 5: Extra Call & Collectors
            \App\Filament\Sales\Widgets\ExtraCallWidget::class,
            \App\Filament\Sales\Widgets\TopCollectorsWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1; // Each KPI widget shows as full width with 4 stats inside
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 2;
    }
}
