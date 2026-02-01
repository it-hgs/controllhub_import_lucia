<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SalesAnalytics extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected string $view = 'filament.pages.sales-analytics';

    protected static ?string $navigationLabel = 'Sales Analytics';
    protected static ?string $title = 'Sales Analytics';
    protected static string|UnitEnum|null $navigationGroup = 'Analytics';
    protected static ?int $navigationSort = 2;

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\Analytics\SalesComparisonWidget::class,
        ];
    }

    public function getFooterWidgets(): array
    {
        return [
            \App\Filament\Widgets\Analytics\SalesTrendWidget::class,
            \App\Filament\Widgets\Analytics\CustomerSegmentWidget::class,
            \App\Filament\Widgets\Analytics\TopCustomersWidget::class,
            \App\Filament\Widgets\Analytics\TopProductsWidget::class,
            \App\Filament\Widgets\Analytics\SalesByCityWidget::class,
            \App\Filament\Widgets\Analytics\SalesBySalespersonWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 4;
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 2;
    }
}
