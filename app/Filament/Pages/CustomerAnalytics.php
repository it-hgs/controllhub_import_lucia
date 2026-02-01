<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CustomerAnalytics extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected string $view = 'filament.pages.customer-analytics';

    protected static ?string $navigationLabel = 'Customer Analytics';
    protected static ?string $title = 'Customer Analytics';
    protected static string|UnitEnum|null $navigationGroup = 'Analytics';
    protected static ?int $navigationSort = 1;

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\Analytics\CustomerOverviewWidget::class,
        ];
    }

    public function getFooterWidgets(): array
    {
        return [
            \App\Filament\Widgets\Analytics\TopCustomersWidget::class,
            \App\Filament\Widgets\Analytics\SalesTrendWidget::class,
            \App\Filament\Widgets\Analytics\CustomerSegmentWidget::class,
            \App\Filament\Widgets\Analytics\PaymentAgingWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 5;
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 2;
    }
}
